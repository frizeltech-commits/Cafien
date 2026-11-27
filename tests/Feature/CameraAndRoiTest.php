<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Camera;
use App\Models\TableRegion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CameraAndRoiTest extends TestCase
{
    use RefreshDatabase;

    private function tinyPng(): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('frame.png', $pngBytes);
    }

    public function test_only_owner_and_admin_can_access_cameras_and_private_preview_frames(): void
    {
        Storage::fake('local');

        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        $stored = $this->tinyPng()->store('camera-previews', 'local');
        $camera = Camera::factory()->create([
            'preview_image_path' => $stored,
            'frame_width' => 1280,
            'frame_height' => 720,
        ]);

        // Guests redirected to login even for private preview frame
        $this->get(route('manage.cameras.index'))->assertRedirect(route('login'));
        $this->get(route('manage.cameras.preview.show', $camera))->assertRedirect(route('login'));

        // Staff and customer strictly forbidden from camera console, preview, and ROI export
        foreach ([$staff, $customer] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('manage.cameras.index'))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('manage.cameras.preview.show', $camera))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('manage.cameras.roi-export', $camera))->assertForbidden();
        }

        // Owner and admin permitted, and preview sends no-store private cache header
        foreach ([$owner, $admin] as $authorized) {
            $this->actingAs($authorized)
                ->get(route('manage.cameras.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Manage/Cameras/Index'));

            $response = $this->actingAs($authorized)->get(route('manage.cameras.preview.show', $camera));
            $response->assertOk();
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_admin_can_crud_camera_mask_rtsp_credentials_and_validate_preview_upload(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();

        // Reject invalid RTSP scheme and spoofed PHP upload
        $this->actingAs($admin)->post(route('manage.cameras.store'), [
            'name' => 'Bad RTSP Cam',
            'source_type' => Camera::SOURCE_RTSP,
            'source_path' => 'http://invalid.example/stream',
            'preview_image' => UploadedFile::fake()->create('exploit.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors(['source_path', 'preview_image']);

        // Create valid camera with private preview image
        $this->actingAs($admin)->post(route('manage.cameras.store'), [
            'name' => 'Main Hall CCTV',
            'source_type' => Camera::SOURCE_RTSP,
            'source_path' => 'rtsp://camuser:supersecret@192.168.1.50:554/stream1',
            'is_active' => true,
            'preview_image' => $this->tinyPng(),
        ])->assertSessionHasNoErrors();

        $camera = Camera::query()->where('name', 'Main Hall CCTV')->firstOrFail();
        $this->assertNotNull($camera->preview_image_path);
        $this->assertSame(1, $camera->frame_width);
        $this->assertSame(1, $camera->frame_height);
        Storage::disk('local')->assertExists($camera->preview_image_path);

        // Ensure credentials are masked in Inertia response
        $this->actingAs($admin)
            ->get(route('manage.cameras.index', ['camera_id' => $camera->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cameras.0.source_path_masked', 'rtsp://***:***@192.168.1.50:554/stream1')
                ->where('cameras.0.has_preview', true)
            );

        // Replace preview image cleanly removes old file
        $oldPath = $camera->preview_image_path;
        $this->actingAs($admin)->post(route('manage.cameras.preview.upload', $camera), [
            'preview_image' => $this->tinyPng(),
        ])->assertSessionHasNoErrors();

        $camera->refresh();
        $this->assertNotSame($oldPath, $camera->preview_image_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($camera->preview_image_path);

        // Delete camera removes private preview file
        $currentPath = $camera->preview_image_path;
        $this->actingAs($admin)->delete(route('manage.cameras.destroy', $camera))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('cameras', ['id' => $camera->id]);
        Storage::disk('local')->assertMissing($currentPath);
    }

    public function test_admin_can_crud_table_roi_polygons_with_geometry_and_uniqueness_validation(): void
    {
        $owner = User::factory()->owner()->create();
        $camera = Camera::factory()->create();
        $t1 = CafeTable::factory()->create(['table_number' => 'T-01']);
        $t2 = CafeTable::factory()->create(['table_number' => 'T-02']);

        // Reject fewer than 3 points
        $this->actingAs($owner)->post(route('manage.cameras.regions.store', $camera), [
            'table_id' => $t1->id,
            'polygon_points' => [
                ['x' => 0.1, 'y' => 0.1],
                ['x' => 0.4, 'y' => 0.4],
            ],
        ])->assertSessionHasErrors('polygon_points');

        // Reject out-of-range coordinates
        $this->actingAs($owner)->post(route('manage.cameras.regions.store', $camera), [
            'table_id' => $t1->id,
            'polygon_points' => [
                ['x' => -0.1, 'y' => 0.1],
                ['x' => 1.5, 'y' => 0.1],
                ['x' => 0.5, 'y' => 0.5],
            ],
        ])->assertSessionHasErrors(['polygon_points.0.x', 'polygon_points.1.x']);

        // Reject collinear zero-area polygon
        $this->actingAs($owner)->post(route('manage.cameras.regions.store', $camera), [
            'table_id' => $t1->id,
            'polygon_points' => [
                ['x' => 0.1, 'y' => 0.1],
                ['x' => 0.2, 'y' => 0.2],
                ['x' => 0.3, 'y' => 0.3],
            ],
        ])->assertSessionHasErrors('polygon_points');

        // Create valid normalized ROI polygon
        $validPoly = [
            ['x' => 0.1, 'y' => 0.2],
            ['x' => 0.35, 'y' => 0.2],
            ['x' => 0.35, 'y' => 0.55],
            ['x' => 0.1, 'y' => 0.55],
        ];

        $this->actingAs($owner)->post(route('manage.cameras.regions.store', $camera), [
            'table_id' => $t1->id,
            'label' => 'Window T-01',
            'is_active' => true,
            'polygon_points' => $validPoly,
        ])->assertSessionHasNoErrors();

        $region = TableRegion::query()->where('camera_id', $camera->id)->where('table_id', $t1->id)->firstOrFail();
        $this->assertSame('Window T-01', $region->label);
        $this->assertCount(4, $region->polygon_points);

        // Reject duplicate mapping for same table on same camera
        $this->actingAs($owner)->post(route('manage.cameras.regions.store', $camera), [
            'table_id' => $t1->id,
            'polygon_points' => $validPoly,
        ])->assertSessionHasErrors('table_id');

        // Update ROI polygon & reassign table to T-02
        $updatedPoly = [
            ['x' => 0.5, 'y' => 0.2],
            ['x' => 0.8, 'y' => 0.2],
            ['x' => 0.8, 'y' => 0.6],
            ['x' => 0.5, 'y' => 0.6],
        ];

        $this->actingAs($owner)->put(route('manage.regions.update', $region), [
            'table_id' => $t2->id,
            'label' => 'Corner T-02',
            'is_active' => true,
            'polygon_points' => $updatedPoly,
        ])->assertSessionHasNoErrors();

        $region->refresh();
        $this->assertSame($t2->id, $region->table_id);
        $this->assertSame('Corner T-02', $region->label);

        // Verify ROI JSON export matches Python loader contract
        $this->actingAs($owner)
            ->getJson(route('manage.cameras.roi-export', $camera))
            ->assertOk()
            ->assertJson([
                'camera_id' => $camera->id,
                'coordinate_system' => 'normalized_0_1',
            ])
            ->assertJsonCount(1, 'regions')
            ->assertJsonPath('regions.0.table_id', $t2->id);

        // Delete ROI cleanly
        $this->actingAs($owner)->delete(route('manage.regions.destroy', $region))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('table_regions', ['id' => $region->id]);
    }
}

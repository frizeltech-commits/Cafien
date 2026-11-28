import type { PageProps as InertiaPageProps } from '@inertiajs/core';

export type UserRoleSlug = 'owner' | 'admin' | 'staff' | 'customer';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    role: UserRoleSlug | null;
    role_label: string;
    dashboard_route: string;
    is_internal: boolean;
}

export interface SiteSettings {
    shop_name: string | null;
    shop_tagline: string | null;
    shop_description: string | null;
    shop_story: string | null;
    shop_address: string | null;
    shop_phone: string | null;
    shop_email: string | null;
    shop_instagram: string | null;
    shop_map_embed_url: string | null;
    shop_timezone: string | null;
    shop_logo_url?: string | null;
}

export interface OperatingHourItem {
    id: number;
    day_of_week: number;
    day_name: string;
    open_time: string | null;
    close_time: string | null;
    is_closed: boolean;
    formatted: string;
    is_today: boolean;
}

export interface PublicCategory {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    products_count?: number;
}

export interface PublicProduct {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    price: number;
    image_url: string | null;
    availability_status: 'available' | 'sold_out' | 'inactive';
    is_featured: boolean;
    category: {
        id: number;
        name: string;
        slug: string;
    } | null;
}

export interface GalleryItem {
    id: number;
    title: string;
    caption: string | null;
    image_url: string | null;
}

export interface OccupancySummary {
    status: 'live' | 'stale' | 'offline';
    label: string;
    total_active_tables: number | null;
    available_tables: number | null;
    occupied_tables: number | null;
    unknown_tables?: number | null;
    occupancy_percentage: number | null;
    crowd_level: string | null;
    crowd_level_code?: 'quiet' | 'normal' | 'busy' | null;
    last_updated_at: string | null;
}

export interface PublicOccupancyTable {
    id: number;
    table_number: string;
    capacity: number;
    location: string;
    operational_status: 'active' | 'inactive' | 'maintenance';
    occupancy_status: 'occupied' | 'available' | 'unknown';
    has_active_reservation: boolean;
    last_detected_at: string | null;
}

export interface PublicLiveVideoInfo {
    enabled: boolean;
    available: boolean;
    frame_url: string | null;
    camera_name: string | null;
    refresh_interval_ms: number;
    privacy_blur: boolean;
}

export interface PublicOccupancyPayload {
    summary: OccupancySummary;
    tables: PublicOccupancyTable[];
    thresholds: {
        quiet_max: number;
        normal_max: number;
    };
    stale_after_seconds: number;
    poll_interval_ms: number;
    live_video?: PublicLiveVideoInfo;
}

export interface MonitoringCameraItem {
    id: number;
    name: string;
    source_type: CameraSourceType;
    source_path_masked: string;
    status: CameraStatus;
    effective_status: CameraStatus | 'stale';
    is_active: boolean;
    regions_count: number;
    active_regions_count: number;
    last_processed_at: string | null;
    last_error: string | null;
}

export interface MonitoringTableItem {
    id: number;
    table_number: string;
    capacity: number;
    location: string;
    operational_status: 'active' | 'inactive' | 'maintenance';
    occupancy_status: 'occupied' | 'available' | 'unknown';
    raw_occupancy_status: 'occupied' | 'available' | 'unknown';
    confidence: number | null;
    detected_at: string | null;
    has_active_roi: boolean;
    has_active_reservation: boolean;
}

export interface OccupancyLogItem {
    id: number;
    table_number: string;
    location: string | null;
    camera_name: string | null;
    previous_status: string | null;
    status: 'occupied' | 'available' | 'unknown';
    confidence: number | null;
    detected_at: string | null;
}

export interface AdminMonitoringPayload {
    summary: OccupancySummary;
    cameras: MonitoringCameraItem[];
    tables: MonitoringTableItem[];
    recentLogs: OccupancyLogItem[];
    thresholds: {
        quiet_max: number;
        normal_max: number;
    };
    stale_after_seconds: number;
    poll_interval_ms: number;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

export interface SharedPageProps extends InertiaPageProps {
    app: {
        name: string;
    };
    site: SiteSettings;
    auth: {
        user: AuthUser | null;
    };
    flash: {
        status?: string | null;
        error?: string | null;
    };
}

export interface DashboardMetrics {
    totalTables: number | null;
    availableTables: number | null;
    occupiedTables: number | null;
    todayReservations: number | null;
}

export interface ReservationTableItem {
    id: number;
    table_number: string;
    capacity: number;
    location: string;
    description?: string | null;
}

export type ReservationStatus = 'pending' | 'confirmed' | 'cancelled' | 'completed' | 'no_show';

export interface ReservationItem {
    id: number;
    reservation_code: string;
    reservation_date: string;
    start_time: string;
    end_time: string;
    guest_count: number;
    status: ReservationStatus;
    expires_at: string | null;
    notes: string | null;
    can_cancel: boolean;
    created_at: string | null;
    customer: {
        id: number;
        name: string;
        email: string;
    } | null;
    tables: ReservationTableItem[];
}

export interface ModuleAvailability {
    tablesReady: boolean;
    reservationsReady: boolean;
    monitoringReady: boolean;
}

export interface NormalizedPoint {
    x: number;
    y: number;
}

export type CameraSourceType = 'video_file' | 'rtsp';
export type CameraStatus = 'online' | 'offline' | 'processing' | 'error';

export interface CameraItem {
    id: number;
    name: string;
    source_type: CameraSourceType;
    source_path_masked: string;
    status: CameraStatus;
    is_active: boolean;
    has_preview: boolean;
    preview_url: string | null;
    frame_width: number | null;
    frame_height: number | null;
    regions_count: number;
    active_regions_count: number;
    last_processed_at: string | null;
    last_error: string | null;
}

export interface TableOptionItem {
    id: number;
    table_number: string;
    capacity: number;
    location: string;
    operational_status: 'active' | 'inactive' | 'maintenance';
}

export interface TableRegionItem {
    id: number;
    camera_id: number;
    table_id: number;
    label: string | null;
    polygon_points: NormalizedPoint[];
    is_active: boolean;
    updated_at: string | null;
    table: TableOptionItem | null;
}

import type { AxiosStatic } from 'axios';
import type { Directive } from 'vue';

export interface ZiggyRouter {
    current(name?: string, params?: Record<string, unknown>): boolean | string;
    has(name: string): boolean;
}

export interface RouteFn {
    (): ZiggyRouter;
    (name: string, params?: Record<string, unknown> | string | number, absolute?: boolean): string;
}

declare module '*.vue' {
    import type { DefineComponent } from 'vue';
    const component: DefineComponent<Record<string, unknown>, Record<string, unknown>, unknown>;
    export default component;
}

declare module '../../vendor/tightenco/ziggy/dist/vue.m' {
    import type { Plugin } from 'vue';
    export const ZiggyVue: Plugin;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: RouteFn;
        vReveal: Directive<HTMLElement, number | undefined>;
    }
}

declare global {
    interface Window {
        axios: AxiosStatic;
    }

    const Ziggy: Record<string, unknown>;
    const route: RouteFn;
}

export {};

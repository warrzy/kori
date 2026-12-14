import type { route as ziggyRoute } from 'ziggy-js';
import type { PageProps as AppPageProps } from './index';

declare global {
    const route: typeof ziggyRoute;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof ziggyRoute;
    }
}

declare module '@inertiajs/core' {
    // eslint-disable-next-line @typescript-eslint/no-empty-object-type
    interface PageProps extends AppPageProps {}
}

export {};

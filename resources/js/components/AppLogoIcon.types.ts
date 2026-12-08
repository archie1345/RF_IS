import type { HTMLAttributes } from 'vue';

export type Props = {
    className?: HTMLAttributes['class'];
    class?: HTMLAttributes['class'];
    variant?: 'full' | 'mark';
    alt?: string;
    decorative?: boolean;
};

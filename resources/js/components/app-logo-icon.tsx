import { Sprout } from 'lucide-react';
import type { HTMLAttributes } from 'react';

export default function AppLogoIcon(props: HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            {...props}
            className={`flex aspect-square size-7 items-center justify-center rounded-lg bg-emerald-700 text-emerald-200 border border-emerald-500/50 shrink-0 ${props.className || ''}`}
        >
            <Sprout className="size-4" />
        </div>
    );
}

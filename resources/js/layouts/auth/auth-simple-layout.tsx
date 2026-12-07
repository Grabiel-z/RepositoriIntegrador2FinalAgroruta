import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-slate-50 p-6 text-slate-900 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-2 font-medium"
                        >
                            <div className="mb-1 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 border border-emerald-200 shadow-2xs">
                                <AppLogoIcon className="size-6 text-emerald-700" />
                            </div>
                            <span className="sr-only">{title}</span>
                        </Link>

                        {title && (
                            <div className="space-y-1.5 text-center">
                                <h1 className="text-2xl font-black tracking-tight text-slate-900">{title}</h1>
                                {description && (
                                    <p className="text-center text-xs font-medium text-slate-600">
                                        {description}
                                    </p>
                                )}
                            </div>
                        )}
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}

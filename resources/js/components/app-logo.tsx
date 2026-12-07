import { Sprout } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export default function AppLogo() {
    return (
        <div className="flex items-center gap-2.5">
            <div className="flex aspect-square size-9 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-xs border border-emerald-600 shrink-0">
                <Sprout className="size-5 text-emerald-100" />
            </div>
            <div className="flex flex-col text-left">
                <div className="flex items-center gap-1.5">
                    <span className="font-black text-slate-900 text-base tracking-tight leading-none">
                        AgroRuta
                    </span>
                    <Badge className="border border-emerald-300 bg-emerald-100 font-mono text-[9px] font-extrabold text-emerald-800 px-1 py-0 rounded">
                        PE-EXP
                    </Badge>
                </div>
                <span className="text-[10px] font-semibold leading-tight text-slate-500">
                    Expediente personal
                </span>
            </div>
        </div>
    );
}

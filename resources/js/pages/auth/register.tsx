import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import {
    Sprout,
    ShieldCheck,
    ArrowRight,
    User,
    FileText,
    Mail,
    Phone,
    Tractor,
    MapPin,
    Lock,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/register';

type Props = {
    passwordRules?: string;
};

export default function Register({ passwordRules }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        dni: '',
        email: '',
        unidad_productiva: '',
        distrito: '',
        telefono: '',
        password: '',
        password_confirmation: '',
        terms: false,
        privacy_consent: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(store.url(), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-8 text-slate-900 sm:px-6">
            <Head title="Registro de Agricultor - AgroRuta" />

            <div className="w-full max-w-[460px] space-y-4">
                {/* Brand / Header */}
                <div className="space-y-2 text-center">
                    <div className="inline-flex max-w-full items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-800 shadow-xs">
                        <span className="shrink-0 rounded bg-emerald-700 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-white">
                            PE-EXP
                        </span>
                        <Sprout className="h-4 w-4 shrink-0 text-emerald-700" />
                        <span className="text-center leading-tight">Registro de productor</span>
                    </div>

                    <h1 className="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                        Crea tu cuenta de agricultor
                    </h1>
                    <p className="text-xs font-medium text-slate-600 sm:text-sm">
                        Organiza tu predio y tus evidencias de preparación
                    </p>
                </div>

                {/* Main Form Card */}
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-md sm:p-7">
                    <form onSubmit={submit} className="space-y-4">
                        {/* Nombre Completo */}
                        <div className="space-y-1.5">
                            <Label htmlFor="name" className="text-xs font-bold text-slate-800">
                                Nombre completo del productor *
                            </Label>
                            <div className="relative">
                                <User className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                <Input
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                    placeholder="Juan Carlos Mendoza"
                                    className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                />
                            </div>
                            <InputError message={errors.name} />
                        </div>

                        {/* DNI & Teléfono */}
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="dni" className="text-xs font-bold text-slate-800 whitespace-nowrap">
                                    DNI opcional (8 dígitos)
                                </Label>
                                <div className="relative">
                                    <FileText className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="dni"
                                        type="text"
                                        maxLength={8}
                                        value={data.dni}
                                        onChange={(e) => setData('dni', e.target.value)}
                                        placeholder="45892134"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 font-mono text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.dni} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="telefono" className="text-xs font-bold text-slate-800 whitespace-nowrap">
                                    Teléfono / Celular
                                </Label>
                                <div className="relative">
                                    <Phone className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="telefono"
                                        type="tel"
                                        value={data.telefono}
                                        onChange={(e) => setData('telefono', e.target.value)}
                                        placeholder="969 123 456"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.telefono} />
                            </div>
                        </div>

                        {/* Correo Electrónico */}
                        <div className="space-y-1.5">
                            <Label htmlFor="email" className="text-xs font-bold text-slate-800">
                                Correo electrónico *
                            </Label>
                            <div className="relative">
                                <Mail className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    placeholder="productor@campo.pe"
                                    className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                />
                            </div>
                            <InputError message={errors.email} />
                        </div>

                        {/* Unidad Productiva & Distrito */}
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="unidad_productiva" className="text-xs font-bold text-slate-800">
                                    Unidad Productiva
                                </Label>
                                <div className="relative">
                                    <Tractor className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="unidad_productiva"
                                        type="text"
                                        value={data.unidad_productiva}
                                        onChange={(e) => setData('unidad_productiva', e.target.value)}
                                        placeholder="Finca El Valle"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.unidad_productiva} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="distrito" className="text-xs font-bold text-slate-800">
                                    Distrito / Valle
                                </Label>
                                <div className="relative">
                                    <MapPin className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="distrito"
                                        type="text"
                                        value={data.distrito}
                                        onChange={(e) => setData('distrito', e.target.value)}
                                        placeholder="Chulucanas"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.distrito} />
                            </div>
                        </div>

                        {/* Contraseñas */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="password" className="text-xs font-bold text-slate-800">
                                    Contraseña *
                                </Label>
                                <div className="relative">
                                    <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        required
                                        placeholder="Mínimo 8 caracteres"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.password} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password_confirmation" className="text-xs font-bold text-slate-800">
                                    Confirmar contraseña *
                                </Label>
                                <div className="relative">
                                    <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 shrink-0 text-emerald-700" />
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) => setData('password_confirmation', e.target.value)}
                                        required
                                        placeholder="Repetir clave"
                                        className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </div>
                                <InputError message={errors.password_confirmation} />
                            </div>
                        </div>

                        {/* Términos y Condiciones */}
                        <div className="flex items-start gap-2.5 pt-1">
                            <Checkbox
                                id="terms"
                                checked={data.terms}
                                onCheckedChange={(checked) => setData('terms', !!checked)}
                                className="mt-0.5 shrink-0 border-slate-300 data-[state=checked]:border-emerald-700 data-[state=checked]:bg-emerald-700"
                            />
                            <Label htmlFor="terms" className="cursor-pointer text-xs leading-snug text-slate-700">
                                He leído las condiciones del servicio: AgroRuta organiza evidencias y no sustituye a las entidades certificadoras.
                            </Label>
                        </div>
                        <InputError message={errors.terms} />
                        <p className="text-xs"><a href="/privacidad" target="_blank" rel="noreferrer" className="text-emerald-800 underline">Leer el aviso de privacidad completo antes de registrarme</a></p>
                        <label className="flex items-start gap-2 text-xs text-slate-700"><input type="checkbox" checked={data.privacy_consent} onChange={e => setData('privacy_consent', e.target.checked)} />Autorizo el tratamiento de mis datos y documentos para el servicio descrito. Puedo revocar esta autorización.</label>
                        <InputError message={errors.privacy_consent} />

                        {/* Botón Primario */}
                        <Button
                            type="submit"
                            disabled={processing}
                            className="mt-2 flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-700 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                        >
                            {processing ? (
                                <Spinner className="h-4 w-4 shrink-0 text-white" />
                            ) : (
                                <>
                                    <span>Crear cuenta de agricultor</span>
                                    <ArrowRight className="h-4 w-4 shrink-0" />
                                </>
                            )}
                        </Button>
                    </form>

                    {/* Enlace a Login */}
                    <div className="mt-5 border-t border-slate-200 pt-4 text-center">
                        <p className="text-xs text-slate-600">
                            ¿Ya tienes cuenta activa?{' '}
                            <Link
                                href="/login"
                                className="ml-1 font-bold text-emerald-700 hover:text-emerald-800 hover:underline"
                            >
                                Iniciar sesión
                            </Link>
                        </p>
                    </div>
                </div>

                {/* Footer Institucional */}
                <div className="space-y-1.5 pt-1 text-center">
                    <div className="inline-flex max-w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs text-slate-700 shadow-2xs">
                        <ShieldCheck className="h-4 w-4 shrink-0 text-emerald-700" />
                        <span className="font-semibold leading-tight">Orientación documental con fuentes de consulta</span>
                    </div>
                    <p className="text-[11px] font-medium text-slate-500">
                        AgroRuta Perú • Preparación y organización de evidencias
                    </p>
                </div>
            </div>
        </div>
    );
}

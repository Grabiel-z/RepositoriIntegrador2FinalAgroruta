import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    Sprout,
    ShieldCheck,
    Eye,
    EyeOff,
    LogIn,
    Sparkles,
    CheckCircle2,
    UserPlus,
    Lock,
    UserCheck,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request as solicitarRecuperacion } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const [showPassword, setShowPassword] = useState(false);

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-8 text-slate-900 sm:px-6">
            <Head title="Ingreso al Sistema - AgroRuta" />

            <div className="w-full max-w-[440px] space-y-4">
                {/* Cabecera con Marca */}
                <div className="space-y-2 text-center">
                    <div className="inline-flex max-w-full items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-800 shadow-xs">
                        <span className="shrink-0 rounded bg-emerald-700 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-white">
                            PE-EXP
                        </span>
                        <Sprout className="h-4 w-4 shrink-0 text-emerald-700" />
                        <span className="text-center leading-tight">
                            AgroRuta • Acceso personal
                        </span>
                    </div>
                    <h1 className="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                        Bienvenido a AgroRuta
                    </h1>
                    <p className="text-xs font-medium text-slate-600 sm:text-sm">
                        Acceso para agricultores, asesores y administradores
                    </p>
                </div>

                {/* Banner Fotográfico con Overlay Nítido */}
                <div className="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 shadow-sm">
                    <div
                        className="h-28 w-full bg-cover bg-center sm:h-32"
                        style={{
                            backgroundImage: `url('https://images.unsplash.com/photo-1546470427-0d4db154ceb7?auto=format&fit=crop&w=800&q=80')`,
                        }}
                    >
                        <div className="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/50 to-transparent" />
                    </div>

                    <div className="absolute right-4 bottom-3 left-4">
                        <span className="block text-[10px] font-bold tracking-wider text-emerald-300 uppercase">
                            Valle del Alto Piura • Chulucanas
                        </span>
                        <p className="text-xs font-bold text-white drop-shadow-xs">
                            Orientación y organización de tu expediente
                        </p>
                    </div>
                </div>

                {/* Card de Formulario */}
                <div className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-md sm:p-7">
                    {status && (
                        <div className="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-medium text-emerald-800">
                            <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-700" />
                            <span>{status}</span>
                        </div>
                    )}

                    <Form
                        {...store.form()}
                        resetOnSuccess={['password']}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                {/* DNI o Correo unificado */}
                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="email"
                                        className="text-xs font-bold text-slate-800"
                                    >
                                        DNI o Correo electrónico *
                                    </Label>
                                    <div className="relative">
                                        <UserCheck className="absolute top-1/2 left-3.5 h-4 w-4 shrink-0 -translate-y-1/2 text-emerald-700" />
                                        <Input
                                            id="email"
                                            type="text"
                                            name="email"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            placeholder="Ej. 45892134 o productor@campo.pe"
                                            className="min-h-11 rounded-xl border-slate-300 bg-white pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                        />
                                    </div>
                                    <InputError message={errors.email} />
                                </div>

                                {/* Contraseña con Toggle */}
                                <div className="space-y-1.5">
                                    <div className="flex items-center justify-between">
                                        <Label
                                            htmlFor="password"
                                            className="text-xs font-bold text-slate-800"
                                        >
                                            Contraseña *
                                        </Label>
                                        {canResetPassword && (
                                            <Link
                                                href={solicitarRecuperacion()}
                                                className="text-xs font-semibold text-emerald-700 hover:underline"
                                                tabIndex={5}
                                            >
                                                ¿Olvidaste tu contraseña?
                                            </Link>
                                        )}
                                    </div>

                                    <div className="relative">
                                        <Lock className="absolute top-1/2 left-3.5 h-4 w-4 shrink-0 -translate-y-1/2 text-emerald-700" />
                                        <Input
                                            id="password"
                                            name="password"
                                            type={
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            }
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Ingresa tu contraseña"
                                            className="min-h-11 rounded-xl border-slate-300 bg-white pr-10 pl-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowPassword(!showPassword)
                                            }
                                            className="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer p-1 text-slate-500 transition-colors hover:text-slate-900"
                                            title={
                                                showPassword
                                                    ? 'Ocultar contraseña'
                                                    : 'Ver contraseña'
                                            }
                                        >
                                            {showPassword ? (
                                                <EyeOff className="h-4 w-4 shrink-0" />
                                            ) : (
                                                <Eye className="h-4 w-4 shrink-0" />
                                            )}
                                        </button>
                                    </div>
                                    <InputError message={errors.password} />
                                </div>

                                {/* Recordar sesión */}
                                <div className="flex items-center space-x-2.5 pt-0.5">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        tabIndex={3}
                                        className="border-slate-300 data-[state=checked]:border-emerald-700 data-[state=checked]:bg-emerald-700"
                                    />
                                    <Label
                                        htmlFor="remember"
                                        className="cursor-pointer text-xs font-medium text-slate-700"
                                    >
                                        Recordar sesión en este dispositivo
                                    </Label>
                                </div>

                                {/* Botón CTA Primario */}
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    tabIndex={4}
                                    className="mt-2 flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-700 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                                >
                                    {processing ? (
                                        <Spinner className="h-4 w-4 text-white" />
                                    ) : (
                                        <>
                                            <LogIn className="h-4 w-4 shrink-0" />
                                            <span>Ingresar a AgroRuta</span>
                                        </>
                                    )}
                                </Button>
                            </>
                        )}
                    </Form>

                    {/* Botón Secundario Outline / Crear Cuenta */}
                    <div className="pt-2">
                        <Link href="/register" className="block w-full">
                            <div className="w-full cursor-pointer rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-center transition-all hover:border-emerald-300 hover:bg-emerald-50/50">
                                <p className="text-[11px] font-medium text-slate-600">
                                    ¿Aún no has registrado tu unidad productiva?
                                </p>
                                <div className="mt-1 flex items-center justify-center gap-1.5 text-xs font-bold text-emerald-700">
                                    <UserPlus className="h-3.5 w-3.5 shrink-0" />
                                    <span>
                                        Registrar nuevo productor / Crear cuenta
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                        <div className="flex min-w-0 items-center gap-2">
                            <Sparkles className="h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                Ingresa con el correo o DNI de tu cuenta
                                registrada.
                            </span>
                        </div>
                    </div>
                </div>

                {/* Footer Institucional SENASA HU-10 */}
                <div className="space-y-1.5 pt-2 text-center">
                    <div className="inline-flex max-w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs text-slate-700 shadow-2xs">
                        <span className="shrink-0 rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-800">
                            HU-10
                        </span>
                        <ShieldCheck className="h-4 w-4 shrink-0 text-emerald-700" />
                        <span className="leading-tight font-semibold">
                            Orientación basada en fuentes revisadas
                        </span>
                    </div>
                    <p className="text-[11px] font-medium text-slate-500">
                        AgroRuta no emite certificados ni reemplaza a SENASA.
                    </p>
                </div>
            </div>
        </div>
    );
}

/**
 * Ambient declarations for Fortify routes & controllers that are temporarily
 * inactive in config/fortify.php so that inactive UI components typecheck cleanly.
 */

declare module '@/routes/two-factor' {
    export const store: any;
    export const destroy: any;
    export const disable: any;
    export const enable: any;
    export const regenerateRecoveryCodes: any;
    export const confirm: any;
    export const qrCode: any;
    export const recoveryCodes: any;
    export const secretKey: any;
    const twoFactor: any;
    export default twoFactor;
}

declare module '@/routes/two-factor/login' {
    export const store: any;
    const login: any;
    export default login;
}

declare module '@/routes/verification' {
    export const send: any;
    const verification: any;
    export default verification;
}

declare module '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController' {
    export const destroy: any;
    const PasskeyRegistrationController: any;
    export default PasskeyRegistrationController;
}

declare module '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController' {
    export const index: any;
    export const store: any;
    const PasskeyConfirmationController: any;
    export default PasskeyConfirmationController;
}

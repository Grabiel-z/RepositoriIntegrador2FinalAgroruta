export const confirm: any = () => ({ url: '/user/confirm-password', method: 'get' });
confirm.form = () => ({ action: '/user/confirm-password', method: 'get' });

export const confirmation: any = () => ({ url: '/user/confirmed-password-status', method: 'get' });
confirmation.form = () => ({ action: '/user/confirmed-password-status', method: 'get' });

export const email: any = () => ({ url: '#', method: 'post' });
email.form = () => ({ action: '#', method: 'post' });

export const update: any = () => ({ url: '#', method: 'post' });
update.form = () => ({ action: '#', method: 'post' });

export const request: any = () => ({ url: '#', method: 'get' });
request.form = () => ({ action: '#', method: 'get' });

const password = { confirm, confirmation, email, update, request };
export default password;

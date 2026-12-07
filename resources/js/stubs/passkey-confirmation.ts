export const index: any = () => ({ url: '#', method: 'get' });
export const store: any = () => ({ url: '#', method: 'post' });
store.form = () => ({ action: '#', method: 'post' });
const PasskeyConfirmationController = { index, store };
export default PasskeyConfirmationController;

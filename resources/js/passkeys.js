// Passkeys: the sign-in page uses one, and the page Passkeys adds one. Only these two pages load Laravel's package for it.
const device = () => {
    const agent = navigator.userAgent;
    if (/Macintosh/.test(agent)) return navigator.maxTouchPoints > 1 ? 'iPad' : 'Mac';
    return ['iPhone', 'iPad', 'Android', 'Windows', 'Linux'].find((name) => agent.includes(name)) ?? '';
};

export default (words) => ({
    able: Boolean(window.PublicKeyCredential),
    busy: false,
    wrong: '',
    name: device(),
    init() {
        // Fetched now, because a browser may refuse when the question comes too long after the press.
        if (this.able) this.tool().catch(() => {});
    },
    tool: () => import('@laravel/passkeys').then(({ Passkeys }) => Passkeys),
    destroy() {
        if (this.busy) this.tool().then((passkeys) => passkeys.cancel(), () => {});
    },
    async run(work) {
        if (this.busy) return;
        this.busy = true;
        this.wrong = '';
        try {
            await work(await this.tool());
        } catch (error) {
            this.wrong = this.why(error);
        }
        this.busy = false;
    },
    why({ name, status }) {
        if (name === 'UserCancelledError') return words.stopped;
        if (name === 'PasskeyExistsError') return words.known;
        if ([401, 403, 419, 423].includes(status)) return words.late;
        return (status === 422 && words.unknown) || words.broken;
    },
    enter() {
        return this.run(async (passkeys) => {
            const { redirect } = await passkeys.verify({ remember: () => Boolean(document.querySelector('[name=remember]')?.checked) });
            location.assign(redirect);
        });
    },
    add() {
        return this.run(async (passkeys) => {
            await passkeys.register({ name: this.name.trim() || device() || 'Passkey' });
            await this.$wire.added();
        });
    },
});

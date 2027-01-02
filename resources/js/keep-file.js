// What a part of a page needs to hand a file to the reader: the family book, and a picture or PDF of the tree.
// An installed iPhone app would open the file with no way back, so there the share window keeps it.
export const keeps = (words) => ({
    apple: /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
    sharing: false,
    file: null,
    told: '',
    wrong: '',
    mayShare(type) {
        const test = new File(['test'], `test.${type.split('/')[1]}`, { type });
        return (this.apple || /Android/.test(navigator.userAgent)) && Boolean(navigator.canShare?.({ files: [test] }));
    },
    show() {},
    // Asks where to put the file when the browser can, and otherwise hands it to the downloads.
    async save() {
        const { file } = this;
        this.told = this.wrong = '';
        if (window.showSaveFilePicker) {
            try {
                const place = await window.showSaveFilePicker({ suggestedName: file.name, types: [{ accept: { [file.type]: [file.name.slice(file.name.lastIndexOf('.'))] } }] });
                const pen = await place.createWritable();
                await pen.write(file);
                await pen.close();
                this.told = words.kept.replace(':name', () => place.name);
                this.show();
                return;
            } catch (error) {
                if (error.name === 'AbortError') return; // The reader closed the window.
            }
        }
        const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(file), download: file.name });
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 60000);
        this.told = words.down.replace(':name', () => file.name);
        this.show();
    },
    async share() {
        this.told = this.wrong = '';
        try {
            await navigator.share({ files: [this.file] });
            if (this.apple) this.told = words.shared;
        } catch (error) {
            if (error.name !== 'AbortError') this.wrong = words.failed;
        }
    },
});

{{--
    "Capture this page": a picture of the page behind the sheet, without leaving it. The browser
    asks which tab to share (the Screen Capture API, so no library and real pixels), the sheet
    and the Feedback button hide for one frame, and the picture goes into the Screenshots field
    above as if it had been dropped there: same preview, same limits, same upload.
    Hidden where the browser can't do it (phones, plain http).
--}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="ffb-capture"
        x-cloak
        x-show="supported"
        x-data="{
            supported: !! navigator.mediaDevices?.getDisplayMedia,
            busy: false,
            failed: false,
            // Filament's file upload keeps its FilePond instance on its Alpine component.
            pond() {
                const sheet = this.$root.closest('.fi-modal-window, form')
                return [...(sheet?.querySelectorAll('[x-data]') ?? [])]
                    .map((element) => Alpine.$data(element)?.pond)
                    .find((pond) => pond?.addFile)
            },
            async capture() {
                const pond = this.pond()
                let stream
                this.failed = false
                try {
                    stream = await navigator.mediaDevices.getDisplayMedia({ video: { displaySurface: 'browser' }, audio: false, preferCurrentTab: true, selfBrowserSurface: 'include' })
                } catch {
                    return
                }
                this.busy = true
                document.documentElement.classList.add('ffb-capturing')
                try {
                    const video = document.createElement('video')
                    video.muted = true
                    video.srcObject = stream
                    await video.play()
                    // The sheet has to be painted away, and the first frames of a share can be blank.
                    await new Promise((resolve) => setTimeout(resolve, 400))
                    const canvas = document.createElement('canvas')
                    canvas.width = video.videoWidth
                    canvas.height = video.videoHeight
                    canvas.getContext('2d').drawImage(video, 0, 0)
                    const blob = (type, quality) => new Promise((resolve) => canvas.toBlob(resolve, type, quality))
                    let image = await blob('image/png')
                    // The field takes 5 MB: a large screen that doesn't fit as PNG goes as JPEG.
                    if (! image || image.size > 5 * 1024 * 1024) image = await blob('image/jpeg', 0.85)
                    if (! image || ! pond) throw new Error('No screenshot')
                    const name = 'screenshot-' + new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-') + (image.type === 'image/png' ? '.png' : '.jpg')
                    await pond.addFile(new File([image], name, { type: image.type }))
                } catch {
                    this.failed = true
                } finally {
                    stream.getTracks().forEach((track) => track.stop())
                    document.documentElement.classList.remove('ffb-capturing')
                    this.busy = false
                }
            },
        }"
    >
        <button type="button" class="ffb-capture-button" x-on:click="capture()" x-bind:disabled="busy">
            <x-filament::icon icon="heroicon-m-camera" class="ffb-icon ffb-icon-sm" />
            <span>{{ __('filament-feedback::feedback.sheet.capture') }}</span>
        </button>
        <span class="ffb-capture-hint" x-show="! failed">{{ __('filament-feedback::feedback.sheet.capture_hint') }}</span>
        <span class="ffb-capture-hint ffb-error" role="alert" x-show="failed" x-cloak>{{ __('filament-feedback::feedback.sheet.capture_failed') }}</span>
    </div>
</x-dynamic-component>

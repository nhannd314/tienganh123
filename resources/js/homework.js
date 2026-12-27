/*
 * Handing in homework on the lesson page (`[data-homework]`): a recording is sent as soon as it stops, photos as soon as
 * they are picked (shrunk first, so a phone picture fits the upload limit), and what was sent can be deleted. The server
 * answers with the box rendered again.
 */
const MAX_RECORDING_MS = 5 * 60 * 1000;
const MAX_IMAGE_SIDE = 1600;

const shrinkImage = async (file) => {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, MAX_IMAGE_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');

    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');

    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    return new Promise((resolve, reject) => canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('encode'))), 'image/jpeg', 0.82));
};

export function startHomework(root) {
    const list = root.querySelector('[data-homework-list]');
    const status = root.querySelector('[data-homework-status]');
    let recorder = null;
    let isBusy = false;

    const say = (message, isError = false) => {
        status.textContent = message;
        status.hidden = !message;
        status.classList.toggle('text-danger-text', isError);
        status.classList.toggle('text-fg-muted', !isError);
    };

    // Sends one change and swaps in the box rendered again; answers whether it worked.
    const send = async (url, options) => {
        try {
            const response = await fetch(url, {
                ...options,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                say(data.message ?? 'Không gửi được, bạn thử lại nhé.', true);

                return false;
            }

            list.innerHTML = data.html;

            return true;
        } catch {
            say('Mất kết nối, bạn thử lại nhé.', true);

            return false;
        }
    };

    const upload = (type, blob, name) => {
        const body = new FormData();

        body.append('type', type);

        if (blob) {
            body.append('file', blob, name);
        }

        return send(root.dataset.storeUrl, { method: 'POST', body });
    };

    const record = async (button) => {
        if (recorder) {
            recorder.stop();

            return;
        }

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            say('Trình duyệt chưa cho ghi âm. Hãy mở trang bằng https.', true);

            return;
        }

        let stream;

        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            say('Bạn cần cho phép trang dùng micro để thu âm.', true);

            return;
        }

        const chunks = [];
        const current = new MediaRecorder(stream, { audioBitsPerSecond: 32000 });
        const label = button.querySelector('[data-homework-record-label]');
        const startedAt = Date.now();
        const showTime = () => {
            const seconds = Math.floor((Date.now() - startedAt) / 1000);

            label.textContent = `Dừng thu âm (${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')})`;
        };
        const ticker = setInterval(showTime, 500);
        const limit = setTimeout(() => current.stop(), MAX_RECORDING_MS);

        current.ondataavailable = (event) => chunks.push(event.data);
        current.onstop = async () => {
            clearInterval(ticker);
            clearTimeout(limit);
            stream.getTracks().forEach((track) => track.stop());
            recorder = null;
            delete button.dataset.recording;
            isBusy = true;
            say('Đang nộp bản thu âm…');

            if (await upload('audio', new Blob(chunks, { type: current.mimeType }), 'recording')) {
                say('Đã nộp bài tập. Chờ thầy cô duyệt nhé!');
            } else {
                label.textContent = 'Bắt đầu thu âm';
            }

            isBusy = false;
        };

        recorder = current;
        button.dataset.recording = '';
        current.start();
        showTime();
        say('Đang thu âm… tối đa 5 phút.');
    };

    const sendImages = async (input) => {
        const files = [...input.files];
        const remaining = Number(input.dataset.remaining);
        const total = Math.min(files.length, remaining);
        let sent = 0;

        input.value = '';
        isBusy = true;

        for (const file of files.slice(0, remaining)) {
            say(`Đang nộp ảnh ${sent + 1}/${total}…`);

            let image;

            try {
                image = await shrinkImage(file);
            } catch {
                say(`Không đọc được ảnh “${file.name}”.`, true);
                isBusy = false;

                return;
            }

            if (!(await upload('image', image, 'photo.jpg'))) {
                isBusy = false;

                return;
            }

            sent += 1;
        }

        isBusy = false;
        say(files.length > remaining ? `Chỉ nộp được thêm ${remaining} ảnh, các ảnh còn lại bị bỏ qua.` : 'Đã nộp bài tập. Chờ thầy cô duyệt nhé!');
    };

    root.addEventListener('click', async (event) => {
        const button = event.target.closest('button');

        // While recording, only the stop button works.
        if (!button || isBusy || (recorder && !button.hasAttribute('data-homework-record'))) {
            return;
        }

        if (button.hasAttribute('data-homework-record')) {
            record(button);
        } else if (button.hasAttribute('data-homework-pick')) {
            list.querySelector('[data-homework-images]').click();
        } else if (button.hasAttribute('data-homework-manual') && window.confirm('Chỉ bấm nút này khi đã nộp bài qua Zalo, email hoặc nộp giấy cho thầy cô')) {
            isBusy = true;

            if (await upload('manual')) {
                say('Đã báo nộp bài. Chờ thầy cô duyệt nhé!');
            }

            isBusy = false;
        } else if (button.dataset.homeworkDelete && window.confirm(button.dataset.confirm ?? 'Xóa file đã nộp này?')) {
            isBusy = true;

            if (await send(button.dataset.homeworkDelete, { method: 'DELETE' })) {
                say('Đã xóa.');
            }

            isBusy = false;
        }
    });

    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-homework-images]')) {
            sendImages(event.target);
        }
    });

    // A recording under way or being sent is lost when the page is left.
    window.addEventListener('beforeunload', (event) => {
        if (recorder || isBusy) {
            event.preventDefault();
        }
    });
}

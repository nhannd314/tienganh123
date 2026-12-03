/*
 * Editor of the audio pinned on the pictures of a lesson (admin/lesson-images/index); one editor per picture
 * (`data-lesson-image-editor`).
 *
 * Clicking a point of the picture opens a small form there: pick an audio file and it is uploaded with that point at once
 * (`data-store-url`). A pin can be dragged to another point (saved through `updateUrl` of the pin), and
 * clicking it plays its audio. Escape closes the form. The pins are listed beside the picture, numbered as on the picture, with
 * a player and a button to remove each one (`deleteUrl`).
 *
 * Points are fractions (0 to 1) of the picture width and height, so they do not depend on the size the picture is shown at.
 * `data-audios` is the list of the pins of the picture: {id, x, y, audioUrl, updateUrl, deleteUrl}.
 */
const DRAG_DISTANCE = 0.005;

const setUpEditor = (root) => {
    const { csrf, storeUrl } = root.dataset;
    const part = (name) => root.querySelector(`[data-editor-${name}]`);
    const surface = part('surface');
    const pinsLayer = part('pins');
    const draftDot = part('draft');
    const prompt = part('prompt');
    const fileInput = part('file');
    const submitButton = part('submit');
    const errorText = part('error');
    const list = part('list');
    const emptyText = part('empty');

    let audios = JSON.parse(root.dataset.audios);
    let pending = null;
    let dragging = null;
    let busy = false;
    let player = null;

    const request = (url, options = {}) => fetch(url, {
        ...options,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(options.headers ?? {}) },
    });

    const firstError = async (response, fallback) => {
        const body = await response?.json().catch(() => null);

        return body?.errors ? Object.values(body.errors)[0][0] : (body?.message ?? fallback);
    };

    const pointOf = (event) => {
        const box = surface.getBoundingClientRect();
        const clamp = (value) => Math.min(1, Math.max(0, value));

        return { x: clamp((event.clientX - box.left) / box.width), y: clamp((event.clientY - box.top) / box.height) };
    };

    const placeAt = (element, point) => {
        element.style.left = `${point.x * 100}%`;
        element.style.top = `${point.y * 100}%`;
    };

    const play = (audio) => {
        player?.pause();
        player = new Audio(audio.audioUrl);
        player.play().catch(() => {});
    };

    const save = async (audio, changes) => {
        const response = await request(audio.updateUrl, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ x: audio.x, y: audio.y, ...changes }),
        }).catch(() => null);

        if (!response?.ok) {
            return false;
        }

        const saved = await response.json();

        audios = audios.map((other) => (other.id === saved.id ? saved : other));

        return true;
    };

    const pinOf = (audio, number) => {
        const pin = document.createElement('button');

        pin.type = 'button';
        pin.title = `Audio ${number}`;
        pin.className = 'absolute -mt-4 -ml-4 inline-flex size-8 cursor-grab touch-none items-center justify-center rounded-full border-2 border-on-primary bg-primary text-sm font-bold text-on-primary shadow-card active:cursor-grabbing';
        pin.textContent = number;
        placeAt(pin, audio);

        pin.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            event.stopPropagation();
            closePrompt();
            dragging = { audio, pin, start: pointOf(event), moved: false };
            pin.setPointerCapture(event.pointerId);
        });

        pin.addEventListener('pointermove', (event) => {
            if (dragging?.pin !== pin) {
                return;
            }

            const here = pointOf(event);

            dragging.moved = dragging.moved
                || Math.abs(here.x - dragging.start.x) > DRAG_DISTANCE
                || Math.abs(here.y - dragging.start.y) > DRAG_DISTANCE;

            if (dragging.moved) {
                placeAt(pin, here);
            }
        });

        pin.addEventListener('pointerup', async (event) => {
            if (dragging?.pin !== pin) {
                return;
            }

            event.stopPropagation();

            const { moved } = dragging;

            dragging = null;

            if (!moved) {
                play(audio);

                return;
            }

            const here = pointOf(event);

            if (!(await save(audio, { x: here.x, y: here.y }))) {
                placeAt(pin, audio);
            }

            render();
        });

        return pin;
    };

    const rowOf = (audio, number) => {
        const row = document.createElement('li');
        const top = document.createElement('div');
        const badge = document.createElement('span');
        const name = document.createElement('span');
        const remove = document.createElement('button');
        const sound = document.createElement('audio');

        row.className = 'flex flex-col gap-2 rounded-md border border-line-default p-3';
        top.className = 'flex items-center gap-2';
        badge.className = 'inline-flex size-7 flex-none items-center justify-center rounded-full bg-primary text-sm font-bold text-on-primary';
        badge.textContent = number;

        name.className = 'min-w-0 flex-1 type-label text-fg-strong';
        name.textContent = `Audio ${number}`;

        remove.type = 'button';
        remove.title = remove.ariaLabel = `Xóa audio ${number}`;
        remove.className = 'inline-flex size-8 flex-none cursor-pointer items-center justify-center rounded-full text-danger-text transition-interactive hover:bg-danger-bg';
        remove.innerHTML = '<i class="icon-trash-2 text-lg leading-none" aria-hidden="true"></i>';
        remove.addEventListener('click', () => removeAudio(audio, remove));

        sound.controls = true;
        sound.preload = 'none';
        sound.src = audio.audioUrl;
        sound.className = 'h-9 w-full';

        top.append(badge, name, remove);
        row.append(top, sound);

        return row;
    };

    const render = () => {
        pinsLayer.replaceChildren(...audios.map((audio, index) => pinOf(audio, index + 1)));
        list.replaceChildren(...audios.map((audio, index) => rowOf(audio, index + 1)));
        emptyText.hidden = audios.length > 0;
    };

    const removeAudio = async (audio, button) => {
        if (!confirm('Xóa audio này?')) {
            return;
        }

        button.disabled = true;

        const response = await request(audio.deleteUrl, { method: 'DELETE' }).catch(() => null);

        if (response?.ok) {
            audios = audios.filter((other) => other.id !== audio.id);
            render();
        } else {
            button.disabled = false;
        }
    };

    // The form sits under the clicked point, or above it when the point is near the bottom of the picture.
    const openPrompt = (point) => {
        pending = point;
        fileInput.value = '';
        errorText.hidden = true;
        draftDot.hidden = false;
        placeAt(draftDot, point);

        const below = point.y < 0.6;

        prompt.hidden = false;
        prompt.style.left = `clamp(0px, calc(${point.x * 100}% - 9rem), calc(100% - 18rem))`;
        prompt.style.top = `${point.y * 100}%`;
        prompt.style.transform = below ? 'none' : 'translateY(-100%)';
        prompt.style.marginTop = below ? '1.25rem' : '-1.25rem';
        fileInput.focus();
    };

    const closePrompt = () => {
        pending = null;
        prompt.hidden = true;
        draftDot.hidden = true;
    };

    surface.addEventListener('pointerdown', (event) => {
        if (event.target.closest('button')) {
            return;
        }

        openPrompt(pointOf(event));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePrompt();
        }
    });

    part('cancel').addEventListener('click', closePrompt);

    prompt.addEventListener('submit', async (event) => {
        event.preventDefault();

        const file = fileInput.files[0];

        if (!pending || !file || busy) {
            return;
        }

        const body = new FormData();

        body.append('audio', file);
        body.append('x', pending.x);
        body.append('y', pending.y);

        busy = true;
        submitButton.disabled = true;
        errorText.hidden = true;

        const response = await request(storeUrl, { method: 'POST', body }).catch(() => null);

        busy = false;
        submitButton.disabled = false;

        if (!response?.ok) {
            errorText.textContent = response?.status === 413 ? 'File audio quá lớn.' : await firstError(response, 'Không gắn được audio.');
            errorText.hidden = false;

            return;
        }

        audios = [...audios, await response.json()];
        closePrompt();
        render();
    });

    render();
};

document.querySelectorAll('[data-lesson-image-editor]').forEach(setUpEditor);

{{-- The page to make printable vocabulary tests from a typed word list (see VocabularyTestController). --}}
<x-layouts.app
    title="Kiểm tra từ vựng"
    description="Tạo đề kiểm tra từ vựng dạng PDF từ danh sách từ của bạn: nhiều mã đề, thứ tự từ được trộn ngẫu nhiên, kèm file đáp án."
    main-class="flex flex-col gap-6 pt-6 pb-10"
>
    <x-slot:header>
        <x-site-header />
    </x-slot:header>

    <x-breadcrumbs :items="[
        ['label' => 'Trang chủ', 'href' => route('home')],
        ['label' => 'Kiểm tra từ vựng'],
    ]" class="mx-auto w-full max-w-240" />

    <section class="mx-auto flex w-full max-w-240 flex-col gap-6 rounded-lg bg-surface-card p-6 shadow-card sm:p-8">
        <div class="flex flex-col gap-2">
            <h1 class="type-h1 text-balance text-fg-strong">Tạo đề kiểm tra từ vựng</h1>
            <p class="type-body text-fg-muted">Đề in nghĩa tiếng Việt thành bảng 4 cột, bên dưới mỗi nghĩa có ô trống để học sinh viết từ tiếng Anh. Thứ tự các từ được trộn ngẫu nhiên ở từng mã đề.</p>
        </div>

        @if ($errors->any())
            <x-alert tone="danger" title="Chưa tạo được đề">
                <ul class="list-disc pl-5">
                    @foreach (collect($errors->all())->unique() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('vocabulary-tests.store') }}" class="flex flex-col gap-6">
            @csrf

            <x-text-input label="Tiêu đề" name="title" size="md" maxlength="120" :value="old('title')" placeholder="Kiểm tra từ vựng" />

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Danh sách từ, mỗi từ một dòng, dạng: từ [loại từ] nghĩa</span>
                <textarea
                    name="words"
                    rows="14"
                    required
                    placeholder="apple [n] quả táo&#10;run [v] chạy&#10;beautiful [adj] đẹp"
                    class="w-full rounded-md border border-line-default bg-surface-page p-4 text-lg text-fg-strong outline-none transition-interactive focus:shadow-focus"
                >{{ old('words') }}</textarea>
                <span class="type-body-sm text-fg-muted">Tối đa {{ $maxWords }} từ. Có thể dán danh sách từ chép từ nút "Sao chép" ở trang Từ vựng.</span>
            </label>

            <div class="flex flex-wrap items-end gap-6">
                <x-text-input label="Số lượng mã đề" name="paper_count" type="number" size="md" min="1" :max="$maxPapers" required :value="old('paper_count', 1)" class="w-40" />

                <label class="flex h-12 cursor-pointer items-center gap-3 type-body text-fg-body select-none">
                    <input type="hidden" name="with_answers" value="0">
                    <x-checkbox name="with_answers" value="1" :checked="(bool) old('with_answers', true)" />
                    Tạo thêm file đáp án
                </label>
            </div>

            <div class="flex justify-end">
                <x-button type="submit" size="lg" icon-left="download">Xuất file PDF</x-button>
            </div>
        </form>
    </section>

    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layouts.app>

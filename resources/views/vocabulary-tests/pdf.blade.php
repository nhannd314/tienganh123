{{--
    A vocabulary test for print (DomPDF, see VocabularyTestController): one page block per paper code, its words in a table
    of 4 columns, a row of Vietnamese meanings followed by an empty row where the students write the English words. The
    answer file fills that row with the words. DejaVu Sans is used because it has the Vietnamese letters.
--}}
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #111; }
        .paper { page-break-after: always; }
        .paper:last-child { page-break-after: auto; }
        h1 { font-size: 18px; margin: 0 0 4px; text-align: center; }
        .code { text-align: center; font-weight: bold; margin-bottom: 10px; }
        .student { margin: 8px 0 14px; }
        .words { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .words tr { page-break-inside: avoid; }
        .words td { width: 25%; border: 1px solid #111; padding: 5px 6px; vertical-align: top; }
        .words .meaning td { background: #f2f2f2; white-space: pre-line; }
        .words .answer td { height: 30px; font-weight: bold; vertical-align: middle; }
        .words tr td.empty { border: none; background: #fff; }
        .number { font-weight: bold; }
    </style>
</head>
<body>
    @foreach ($papers as $paper)
        <div class="paper">
            <h1>{{ $withAnswers ? 'Đáp án · ' : '' }}{{ $title }}</h1>

            @if ($showCode)
                <div class="code">Mã đề {{ $paper['code'] }}</div>
            @endif

            @unless ($withAnswers)
                <div class="student">Họ và tên: ................................................ &nbsp;&nbsp; Lớp: ................</div>
            @endunless

            <table class="words">
                @foreach (array_chunk($paper['words'], 4) as $rowIndex => $row)
                    <tr class="meaning">
                        @foreach ($row as $index => $word)
                            <td><span class="number">{{ $rowIndex * 4 + $index + 1 }}.</span> {{ $word['meaning'] }}</td>
                        @endforeach
                        @for ($i = count($row); $i < 4; $i++)
                            <td class="empty"></td>
                        @endfor
                    </tr>
                    <tr class="answer">
                        @foreach ($row as $word)
                            <td>{{ $withAnswers ? $word['word'] : '' }}</td>
                        @endforeach
                        @for ($i = count($row); $i < 4; $i++)
                            <td class="empty"></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
</body>
</html>

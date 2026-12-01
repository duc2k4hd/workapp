<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Support\DateTimeHelper;
use ZipArchive;

class ExportService
{
    /**
     * Xuất báo cáo CSV có UTF-8 BOM để mở trực tiếp trên Excel giữ nguyên tiếng Việt có dấu.
     *
     * @param  array<string, mixed>  $report
     */
    public function toCsv(array $report): string
    {
        $handle = fopen('php://temp', 'r+b');
        if ($handle === false) {
            return '';
        }

        // UTF-8 BOM
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($this->buildOverviewRows($report) as $row) {
            fputcsv($handle, array_map([$this, 'sanitizeCell'], $row));
        }

        fputcsv($handle, []);
        fputcsv($handle, array_map([$this, 'sanitizeCell'], ['DANH SÁCH CÔNG VIỆC TRONG KỲ']));
        fputcsv($handle, array_map([$this, 'sanitizeCell'], [
            'ID', 'Tiêu đề', 'Trạng thái', 'Ưu tiên', 'Dự án', 'Ngày dự kiến', 'Thời gian ước tính (phút)', 'Thực tế (phút)', 'Số lần chuyển tiếp',
        ]));

        foreach ($report['current']['tasks'] as $task) {
            /** @var Task $task */
            fputcsv($handle, array_map([$this, 'sanitizeCell'], [
                $task->id,
                $task->title,
                $task->status->label(),
                $task->priority->value,
                $task->project?->name ?? 'Inbox',
                DateTimeHelper::formatDate($task->scheduled_date) ?? '',
                $task->estimated_minutes ?? 0,
                $task->actual_minutes ?? 0,
                $task->rollover_count ?? 0,
            ]));
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * Xuất JSON báo cáo có cấu trúc đầy đủ.
     *
     * @param  array<string, mixed>  $report
     */
    public function toJson(array $report): string
    {
        $payload = [
            'period' => $report['period'],
            'period_label' => $report['period_label'],
            'start_date' => $report['start_date'],
            'end_date' => $report['end_date'],
            'unique_tasks' => $report['current']['unique_tasks'],
            'daily_plan_snapshot' => $report['current']['daily_plan_snapshot'],
            'rollover_events' => $report['current']['rollover_events'],
            'total_worked_seconds' => $report['current']['total_worked_seconds'],
            'comparison' => $report['comparison'],
            'series' => $report['series'],
            'projects' => $report['projects'],
            'goals' => $report['goals'],
            'delayed_tasks' => $report['delayed_tasks'],
            'tasks' => $report['current']['tasks']->map(fn (Task $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'status' => $t->status->value,
                'status_label' => $t->status->label(),
                'priority' => $t->priority->value,
                'project_name' => $t->project?->name,
                'scheduled_date' => $t->scheduled_date?->toDateString(),
                'estimated_minutes' => $t->estimated_minutes,
                'actual_minutes' => $t->actual_minutes,
                'rollover_count' => $t->rollover_count,
            ])->values()->all(),
        ];

        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Tạo tệp Excel .xlsx chuẩn OOXML bằng ZipArchive thuần PHP (không phụ thuộc thư viện ngoài).
     *
     * @param  array<string, mixed>  $report
     */
    public function toXlsx(array $report): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'workapp_xlsx_');
        if ($tempFile === false) {
            return '';
        }

        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempFile);

            return '';
        }

        $overviewRows = array_merge(
            $this->buildOverviewRows($report),
            [[]],
            [['Mốc thời gian', 'Việc hợp lệ', 'Hoàn thành', 'Đã hủy', 'Tỷ lệ (%)', 'Thời gian làm (phút)', 'Chuyển tiếp']],
            array_map(fn (array $row): array => [
                $row['label'],
                $row['valid_total'],
                $row['completed'],
                $row['cancelled'],
                $row['completion_rate'] !== null ? $row['completion_rate'].'%' : 'Chưa có dữ liệu',
                $row['worked_minutes'],
                $row['rollover_count'],
            ], $report['series'])
        );

        $taskRows = [[
            'ID', 'Tiêu đề', 'Trạng thái', 'Ưu tiên', 'Dự án', 'Ngày dự kiến', 'Ước tính (phút)', 'Thực tế (phút)', 'Số lần chuyển tiếp',
        ]];
        foreach ($report['current']['tasks'] as $task) {
            /** @var Task $task */
            $taskRows[] = [
                $task->id,
                $task->title,
                $task->status->label(),
                $task->priority->value,
                $task->project?->name ?? 'Inbox',
                DateTimeHelper::formatDate($task->scheduled_date) ?? '',
                $task->estimated_minutes ?? 0,
                $task->actual_minutes ?? 0,
                $task->rollover_count ?? 0,
            ];
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="TongQuan" sheetId="1" r:id="rId1"/>'
            .'<sheet name="CongViec" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($overviewRows));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildWorksheetXml($taskRows));
        $zip->close();

        $binary = (string) file_get_contents($tempFile);
        @unlink($tempFile);

        return $binary;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<list<mixed>>
     */
    private function buildOverviewRows(array $report): array
    {
        $u = $report['current']['unique_tasks'];
        $snap = $report['current']['daily_plan_snapshot'];

        return [
            ['BÁO CÁO HIỆU SUẤT WORK APP', $report['period_label']],
            ['Từ ngày', $report['start_formatted'], 'Đến ngày', $report['end_formatted']],
            ['Công việc duy nhất (Hợp lệ)', $u['valid_total'], 'Đã hoàn thành', $u['completed'], 'Chưa xong', $u['incomplete'], 'Đã hủy (riêng)', $u['cancelled']],
            ['Tỷ lệ hoàn thành (Unique)', $u['completion_rate'] !== null ? $u['completion_rate'].'%' : 'Chưa có dữ liệu'],
            ['Lượt xuất hiện kế hoạch ngày', $snap['appearances'], 'Tỷ lệ theo snapshot ngày', $snap['completion_rate'] !== null ? $snap['completion_rate'].'%' : 'Chưa có dữ liệu'],
            ['Lượt chuyển tiếp trong kỳ', $report['current']['rollover_events']],
            ['Tổng thời gian tập trung (phút)', (int) round($report['current']['total_worked_seconds'] / 60)],
        ];
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $rNum = $rowIndex + 1;
            $xml .= "<row r=\"{$rNum}\">";
            foreach ($row as $colIndex => $val) {
                $colRef = $this->columnLetters($colIndex).$rNum;
                if (is_int($val) || is_float($val)) {
                    $xml .= "<c r=\"{$colRef}\" t=\"n\"><v>{$val}</v></c>";
                } else {
                    $escaped = htmlspecialchars($this->sanitizeCell($val), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= "<c r=\"{$colRef}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
                }
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function columnLetters(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    private function sanitizeCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}

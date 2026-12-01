<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class TaskConflictException extends RuntimeException
{
    public function __construct(
        string $message = 'Công việc vừa được cập nhật ở phiên khác. Vui lòng tải lại dữ liệu mới nhất trước khi lưu.',
    ) {
        parent::__construct($message);
    }
}

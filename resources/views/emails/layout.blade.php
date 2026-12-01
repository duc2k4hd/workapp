<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Work App' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#0F172A;font-size:14px;line-height:1.5;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8FAFC;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="padding:16px 24px;border-bottom:1px solid #E2E8F0;background-color:#FFFFFF;">
                            <strong style="font-size:16px;color:#2563EB;">Work App</strong>
                            <span style="color:#64748B;font-size:12px;"> · Quản Lý Công Việc Cá Nhân</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 24px;border-top:1px solid #E2E8F0;background-color:#F8FAFC;font-size:12px;color:#64748B;">
                            Email tự động từ <a href="{{ \App\Support\AppUrl::to('/') }}" style="color:#2563EB;text-decoration:none;">{{ config('workapp.domain') }}</a> · Múi giờ {{ config('workapp.timezone') }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

<x-mail::message>
# Mail Configuration Test

This is a test email from **{{ $appName }}** to verify your mail configuration is working correctly.

## Configuration Details

- **Mailer**: {{ $mailer }}
- **Sent at**: {{ $time }}
- **Environment**: {{ config('app.env') }}

## Next Steps

If you received this email, your mail configuration is working! You can now:

1. Configure your production SMTP credentials in `.env`
2. Test with different mailers (Mailgun, SendGrid, SES, etc.) using the `--mailer` option
3. Set up email notifications for your application

## Troubleshooting

If you didn't receive this email:
- Check your spam/junk folder
- Verify your `.env` mail settings
- Check Laravel logs (`storage/logs/laravel.log`)
- Ensure your SMTP server allows connections from your server IP

---
*This is an automated test email from AutoSwap*
</x-mail::message>
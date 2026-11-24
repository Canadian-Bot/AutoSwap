<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Car Matching Your Alert</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f4f5; color: #18181b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <tr>
            <td>
                <!-- Header -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 12px 12px 0 0; overflow: hidden;">
                    <tr>
                        <td style="padding: 24px; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 700;">AutoSwap</h1>
                            <p style="margin: 8px 0 0; color: #bfdbfe; font-size: 14px;">Your car alert matched a new listing</p>
                        </td>
                    </tr>
                </table>

                <!-- Content -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 0 0 12px 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="padding: 32px 24px;">
                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.6; color: #18181b;">Hi {{ $alert->email }},</p>

                            <p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #3f3f46;">Great news! A new car has been listed that matches your alert criteria.</p>

                            <!-- Car Card -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #e4e4e7; border-radius: 8px; overflow: hidden; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="width: 100px; vertical-align: top; padding-right: 16px;">
                                                    @if ($car->coverThumbUrl())
                                                        <img src="{{ $car->coverThumbUrl() }}" alt="{{ $car->title }}" style="width: 100px; height: 75px; object-fit: cover; border-radius: 6px; display: block;">
                                                    @else
                                                        <div style="width: 100px; height: 75px; background-color: #f4f4f5; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #a1a1aa; font-size: 24px;">🚗</div>
                                                    @endif
                                                </td>
                                                <td style="vertical-align: top;">
                                                    <h2 style="margin: 0 0 8px; font-size: 18px; font-weight: 600; color: #18181b;">{{ $car->title }}</h2>
                                                    <p style="margin: 0 0 4px; font-size: 14px; color: #71717a;">{{ $car->city }}, {{ $car->state }}</p>
                                                    <p style="margin: 0 0 8px; font-size: 20px; font-weight: 700; color: #2563eb;">₦{{ number_format($car->price / 100) }}</p>
                                                    @if ($car->year)
                                                        <p style="margin: 0 0 4px; font-size: 13px; color: #71717a;">Year: {{ $car->year }} | Mileage: {{ number_format($car->mileage) }} km</p>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Alert Details -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #fafafa; border-radius: 8px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <p style="margin: 0 0 8px; font-size: 13px; font-weight: 600; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;">Your Alert Criteria</p>
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 13px; color: #3f3f46;">
                                            @if ($alert->make)
                                                <tr><td style="padding: 4px 0; color: #71717a;">Make:</td><td style="padding: 4px 0; text-align: right;">{{ $alert->make }}</td></tr>
                                            @endif
                                            @if ($alert->model)
                                                <tr><td style="padding: 4px 0; color: #71717a;">Model:</td><td style="padding: 4px 0; text-align: right;">{{ $alert->model }}</td></tr>
                                            @endif
                                            @if ($alert->min_price || $alert->max_price)
                                                <tr><td style="padding: 4px 0; color: #71717a;">Price Range:</td><td style="padding: 4px 0; text-align: right;">
                                                    {{ $alert->min_price ? '₦' . number_format($alert->min_price / 100) : 'Any' }} - {{ $alert->max_price ? '₦' . number_format($alert->max_price / 100) : 'Any' }}
                                                </td></tr>
                                            @endif
                                            @if ($alert->year_from || $alert->year_to)
                                                <tr><td style="padding: 4px 0; color: #71717a;">Year Range:</td><td style="padding: 4px 0; text-align: right;">{{ $alert->year_from ?? 'Any' }} - {{ $alert->year_to ?? 'Any' }}</td></tr>
                                            @endif
                                            @if ($alert->state)
                                                <tr><td style="padding: 4px 0; color: #71717a;">State:</td><td style="padding: 4px 0; text-align: right;">{{ $alert->state }}</td></tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="text-align: center;">
                                        <a href="{{ route('cars.show', $car) }}" style="display: inline-block; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #ffffff; text-decoration: none; padding: 14px 28px; border-radius: 8px; font-size: 16px; font-weight: 600;">View Car Details</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- Footer -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top: 24px; text-align: center;">
                    <tr>
                        <td style="padding: 16px;">
                            <p style="margin: 0 0 8px; font-size: 12px; color: #a1a1aa;">You received this because you created a car alert on AutoSwap.</p>
                            <p style="margin: 0; font-size: 12px; color: #a1a1aa;">
                                <a href="{{ route('my.alerts') }}" style="color: #2563eb; text-decoration: none;">Manage your alerts</a> |
                                <a href="{{ route('home') }}" style="color: #2563eb; text-decoration: none;">Visit AutoSwap</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
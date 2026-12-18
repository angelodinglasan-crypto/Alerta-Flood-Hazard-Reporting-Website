<div style="margin:0;padding:24px;background:#F3F4F6;font-family:Arial,sans-serif;color:#111827;">
    <div style="max-width:620px;margin:0 auto;background:#FFFFFF;border-radius:12px;border:1px solid #E5E7EB;overflow:hidden;">
        <div style="background:#0B2545;padding:20px 24px;color:#FFFFFF;">
            <div style="font-size:20px;font-weight:800;letter-spacing:0.5px;">ALERTA</div>
            <div style="font-size:13px;opacity:0.85;margin-top:4px;">{{ $isFilipino ? 'Update sa aplikasyon ng account' : 'Account application update' }}</div>
        </div>

        <div style="padding:24px;">
            <p style="margin:0 0 16px;font-size:15px;">{{ $isFilipino ? 'Kumusta' : 'Hello' }} {{ $applicantName }},</p>

            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
                {{ $isFilipino ? 'Hindi naaprubahan ang iyong aplikasyon para sa ALERTA citizen account.' : 'Your ALERTA citizen account application was not approved.' }}
            </p>

            <div style="background:#FFF7F7;border:1px solid #FECACA;border-left:4px solid #DC2626;border-radius:8px;padding:14px 16px;">
                <div style="color:#991B1B;font-size:11px;font-weight:800;letter-spacing:0.5px;text-transform:uppercase;margin-bottom:6px;">
                    {{ $isFilipino ? 'Dahilan ng pagtanggi' : 'Reason for rejection' }}
                </div>
                <div style="color:#374151;font-size:14px;line-height:1.6;">
                    {{ $reason }}
                </div>
            </div>

            <p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#4B5563;">
                {{ $isFilipino ? 'Kung naniniwala kang nagkamali sa desisyong ito, makipag-ugnayan sa numerong ito: +63 934 822 6051.' : 'If you believe this decision was made in error, please contact this number: +63 934 822 6051.' }}
            </p>

            <p style="margin:20px 0 0;font-size:13px;font-weight:700;color:#0B2545;">
                {{ $isFilipino ? 'Pangangasiwa ng ALERTA Account' : 'ALERTA Account Administration' }}
            </p>
        </div>
    </div>
</div>

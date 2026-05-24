@if(!empty($whatsappUrl ?? null) || !empty($instagramUrl ?? null))
<table style="width: 100%; margin-bottom: 10px;">
    <tr>
        <td style="vertical-align: top;">
            {{-- WhatsApp QR --}}
            @if(!empty($whatsappUrl))
                <p style="margin: 0;"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;WhatsApp</strong></p><br/>
                <img src="{{ asset($whatsappUrl) }}" width="125" height="125">
            @endif
        </td>
        <td style="vertical-align: top; text-align: center; font-size: 22px;">{{ getSetting('invoice_pdf_top_title') ?? ''}}</td>
        <td align="right" style="vertical-align: top;">
            {{-- Instagram QR --}}
            @if(!empty($instagramUrl))
                <p style="margin: 0;"><strong>Instagram&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</strong></p><br/>
                <img src="{{ asset($instagramUrl) }}" width="125" height="125">
            @endif
        </td>
    </tr>
</table>
@endif
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Se solicita el OK de {{ $area }}</title>
</head>
<body style="margin: 0; padding: 0; min-width: 100%; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #dcdcdc; font-family: Arial, sans-serif;">
        <tr>
            <td bgcolor="#002E80" align="center" style="padding: 20px 10px;">
                <img src="http://buenosairesenergia.com.ar/img/logo_50b.png" alt="BAESA Logo" width="140" height="50" style="display: block; border: 0;">
            </td>
        </tr>
        <tr>
            <td style="padding: 30px 20px;">
                <h2 style="margin: 0 0 15px 0; font-size: 18px; color: #1F2937;">Se solicita el OK de {{ $area }}</h2>
                <p style="margin: 0 0 8px 0; font-size: 16px; color: #4B5563;">Orden de compra: <strong>{{ $numeroOc }}</strong></p>
                @if ($proveedor)
                    <p style="margin: 0 0 8px 0; font-size: 16px; color: #4B5563;">Proveedor: {{ $proveedor }}</p>
                @endif
                @if ($fechaPedidoDocumentacion)
                    <p style="margin: 0 0 8px 0; font-size: 16px; color: #4B5563;">Documentación pedida al proveedor el {{ $fechaPedidoDocumentacion }}</p>
                @endif
                <p style="margin: 16px 0 0 0; font-size: 14px; color: #6B7280;">Solicitado por {{ $solicitante }}.</p>
                <p style="margin: 24px 0 0 0;" align="center">
                    <a href="{{ $url }}" style="background-color: #002E80; border-radius: 4px; color: #ffffff; display: inline-block; font-size: 14px; font-weight: bold; line-height: 40px; text-align: center; text-decoration: none; width: 200px;">Ver la OC</a>
                </p>
            </td>
        </tr>
        <tr>
            <td bgcolor="#F3F4F6" align="center" style="padding: 20px;">
                <p style="margin: 0; font-size: 12px; color: #6B7280;">&copy; {{ now()->format('Y') }} BAESA. Todos los derechos reservados.</p>
            </td>
        </tr>
    </table>
</body>
</html>

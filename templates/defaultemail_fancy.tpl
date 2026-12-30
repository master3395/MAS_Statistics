{* Statistics email report - modern "fancy" design (inline styles for mail clients) *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistics report</title>
</head>
<body style="margin:0;padding:0;background-color:#e8eef6;font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#e8eef6;padding:24px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #cfd8e3;">
        <tr>
          <td style="padding:22px 24px;background:linear-gradient(135deg, #1a2332 0%, #2d3a4f 100%);color:#e7ecf3;">
            <p style="margin:0 0 6px 0;font-size:13px;letter-spacing:0.06em;text-transform:uppercase;opacity:0.85;">CMS Made Simple - Statistics</p>
            <h1 style="margin:0;font-size:22px;font-weight:700;line-height:1.25;">Site statistics summary</h1>
          </td>
        </tr>
        <tr>
          <td style="padding:20px 24px 8px 24px;color:#1e293b;">
            <h2 style="margin:0 0 12px 0;font-size:15px;font-weight:600;color:#334155;">Overview</h2>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
              <tr>
                <td style="width:50%;padding:10px 8px 10px 0;vertical-align:top;">
                  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;">
                    <tr>
                      <td style="padding:16px 16px;">
                        <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:#166534;">Total hits</div>
                        <div style="font-size:22px;font-weight:700;color:#14532d;line-height:1.35;margin-top:6px;font-variant-numeric:tabular-nums;">{$total_grouped|escape}</div>
                        {if $total_human|default:'' != ''}
                        <div style="font-size:12px;color:#15803d;line-height:1.35;margin-top:4px;">{$total_human|escape}</div>
                        {/if}
                      </td>
                    </tr>
                  </table>
                </td>
                <td style="width:50%;padding:10px 0 10px 8px;vertical-align:top;">
                  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;">
                    <tr>
                      <td style="padding:16px 16px;">
                        <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:#1e40af;">Total pageviews</div>
                        <div style="font-size:22px;font-weight:700;color:#1e3a8a;line-height:1.35;margin-top:6px;font-variant-numeric:tabular-nums;">{$pageviews_grouped|escape}</div>
                        {if $pageviews_human|default:'' != ''}
                        <div style="font-size:12px;color:#1d4ed8;line-height:1.35;margin-top:4px;">{$pageviews_human|escape}</div>
                        {/if}
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:4px 24px 20px 24px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
              <tr>
                <td colspan="2" style="padding:12px 16px;font-size:13px;font-weight:600;color:#475569;border-bottom:1px solid #e2e8f0;">Period metrics</td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Hits today</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$today_grouped|escape}
                  {if $today_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#64748b;">{$today_human|escape}</span>{/if}
                </td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Hits this week</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$thisweek_grouped|escape}
                  {if $thisweek_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#64748b;">{$thisweek_human|escape}</span>{/if}
                </td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Hits this month</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$thismonth_grouped|escape}
                  {if $thismonth_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#64748b;">{$thismonth_human|escape}</span>{/if}
                </td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Hits this year</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$thisyear_grouped|escape}
                  {if $thisyear_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#64748b;">{$thisyear_human|escape}</span>{/if}
                </td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Most popular browser</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;">{$topbrowser|escape}</td>
              </tr>
              {if $topbrowser_note|default:'' != ''}
              <tr>
                <td colspan="2" style="padding:4px 16px 12px 16px;font-size:12px;color:#64748b;line-height:1.4;border-bottom:1px solid #f1f5f9;">{$topbrowser_note|escape}</td>
              </tr>
              {/if}
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #f1f5f9;vertical-align:top;">Most popular OS</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;border-bottom:1px solid #f1f5f9;vertical-align:top;line-height:1.35;">{$topos|escape}</td>
              </tr>
              {if $topos_note|default:'' != ''}
              <tr>
                <td colspan="2" style="padding:4px 16px 12px 16px;font-size:12px;color:#64748b;line-height:1.4;border-bottom:1px solid #f1f5f9;">{$topos_note|escape}</td>
              </tr>
              {/if}
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#64748b;vertical-align:top;">Most frequent country</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#0f172a;text-align:right;vertical-align:top;line-height:1.35;">{$topcountry|escape}</td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:0 24px 22px 24px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;">
              <tr>
                <td colspan="2" style="padding:12px 16px;font-size:13px;font-weight:600;color:#9a3412;border-bottom:1px solid #ffedd5;">Since last email</td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#c2410c;border-bottom:1px solid #ffedd5;vertical-align:top;">Hits</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#7c2d12;text-align:right;border-bottom:1px solid #ffedd5;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$totalsinceemail_grouped|escape}
                  {if $totalsinceemail_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#c2410c;">{$totalsinceemail_human|escape}</span>{/if}
                </td>
              </tr>
              <tr>
                <td style="padding:12px 16px;font-size:13px;color:#c2410c;vertical-align:top;">Pageviews</td>
                <td style="padding:12px 16px;font-size:13px;font-weight:600;color:#7c2d12;text-align:right;vertical-align:top;line-height:1.35;font-variant-numeric:tabular-nums;">
                  {$pageviewssinceemail_grouped|escape}
                  {if $pageviewssinceemail_human|default:'' != ''}<br/><span style="font-size:11px;font-weight:500;color:#c2410c;">{$pageviewssinceemail_human|escape}</span>{/if}
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:12px 24px 20px 24px;font-size:11px;color:#94a3b8;text-align:center;border-top:1px solid #f1f5f9;">
            This message was generated by the CMS Made Simple Statistics module.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>

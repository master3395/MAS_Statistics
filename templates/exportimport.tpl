<img width="80" alt="{$exportimporttitle|default:''}" src="../modules/MAS_Statistics/icons/crystalclear/settings.png" title="{$exportimporttitle|default:''}" style="float:right;" />

<style>
.export-import-container { max-width: 900px; margin: 20px 0; }
.export-import-section { background: #ffffff; border: 1px solid #ddd; border-radius: 4px; padding: 25px; margin-bottom: 25px; }
.export-import-section h3 { margin-top: 0; margin-bottom: 15px; color: #333; font-size: 1.2em; font-weight: bold; border-bottom: 2px solid #1976d2; padding-bottom: 8px; }
.export-import-section p { color: #333; line-height: 1.7; margin: 12px 0; font-size: 1em; }
.export-import-section p.description { color: #555; font-size: 1em; margin-bottom: 15px; }
.import-form { margin-top: 20px; }
.import-form .pageoverflow { margin: 10px 0; }
.export-import-section form { display: inline-block; margin-right: 5px; }
.import-result { padding: 15px; margin: 15px 0; border-radius: 4px; font-size: 1em; line-height: 1.6; }
.import-result.success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
.import-result.error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
.import-result.warning { background: #fff3cd; border: 1px solid #ffeeba; color: #856404; }
.import-result ul { margin: 10px 0; padding-left: 25px; }
.import-result li { margin: 5px 0; line-height: 1.6; }
.import-stats { margin-top: 15px; padding: 12px; background: #e7f3ff; border-left: 4px solid #1976d2; }
.import-stats strong { color: #1976d2; font-weight: bold; }
.export-import-note { font-size: 1em; color: #555; margin-top: 18px; line-height: 1.7; }
.export-import-note strong { color: #333; font-weight: bold; }
@media (max-width: 768px) {
  .export-import-section { padding: 15px; }
  .export-import-section form { display: block; width: 100%; margin: 5px 0; }
  .export-import-section form input[type="submit"] { width: 100%; }
  .export-import-section h3 { font-size: 1.1em; }
  .export-import-section p { font-size: 0.95em; }
}
</style>

<div class="export-import-container">
  
  <div class="export-import-section">
    <h3>{$exporttitle}</h3>
    <p class="description">{$exportdesc}</p>
    <div class="pageoverflow">
      <p class="pageinput">
        {$exportformstart}
        {$exportbutton_submit}
        {$exportformend}
        {$exportcacheformstart}
        {$exportcachebutton_submit}
        {$exportcacheformend}
        {$pdfexportformstart|replace:'<form method': '<form target="_blank" method'}
        {$exportpdfbutton_submit}
        {$pdfexportformend}
        {$csvexportformstart}
        {$exportcsvbutton_submit}
        {$csvexportformend}
      </p>
    </div>
    <p class="export-import-note">
      <strong>Note:</strong> The export includes all statistics data (visitors, page views, countries, browsers, OS, etc.). Use the "Export with cache" option to also include DNS cache and log strings. The exported file is in JSON format and can be imported on another server.
    </p>
    <p class="export-import-note">
      <strong>PDF Export:</strong> {$exportpdfdesc}
    </p>
    <p class="export-import-note">
      <strong>CSV Export:</strong> {$exportcsvdesc}
    </p>
  </div>
  
  <div class="export-import-section">
    <h3>{$importtitle}</h3>
    <p class="description">{$importdesc}</p>
    
    {if $importresult == 'success'}
    <div class="import-result success">
      <strong>✓ Import Successful!</strong>
      {if $importstats}
      <div class="import-stats">
        <p><strong>Imported Records:</strong></p>
        <ul>
          {if $importstats.stat_data > 0}<li>Statistics Data: {$importstats.stat_data} records</li>{/if}
          {if $importstats.visitors > 0}<li>Visitors: {$importstats.visitors} records</li>{/if}
          {if $importstats.visitortrack > 0}<li>Visitor Tracking: {$importstats.visitortrack} records</li>{/if}
          {if $importstats.keyword_pages > 0}<li>Keyword Pages: {$importstats.keyword_pages} records</li>{/if}
          {if $importstats.dnscache > 0}<li>DNS Cache: {$importstats.dnscache} records</li>{/if}
          {if $importstats.logstrings > 0}<li>Log Strings: {$importstats.logstrings} records</li>{/if}
        </ul>
      </div>
      {/if}
    </div>
    {/if}
    
    {if $importresult == 'error'}
    <div class="import-result error">
      <strong>✗ Import Failed</strong>
      {if $importerrors && count($importerrors) > 0}
      <ul>
        {foreach from=$importerrors item=error}
        <li>{$error|escape:'html'}</li>
        {/foreach}
      </ul>
      {/if}
    </div>
    {/if}
    
    {if $importwarnings && count($importwarnings) > 0}
    <div class="import-result warning">
      <strong>⚠ Warnings:</strong>
      <ul>
        {foreach from=$importwarnings item=warning}
        <li>{$warning|escape:'html'}</li>
        {/foreach}
      </ul>
    </div>
    {/if}
    
    <div class="import-form">
      {$importformstart}
      <div class="pageoverflow">
        <p class="pagetext">{$selectfile}:</p>
        <p class="pageinput">{$importfileinput}</p>
      </div>
      <div class="pageoverflow">
        <p class="pageinput">{$importbutton_submit}</p>
      </div>
      {$importformend}
    </div>
    
    <p class="export-import-note">
      <strong>Note:</strong> Importing data will merge with existing statistics. Duplicate records will be handled intelligently (statistics will be added, visitors will be assigned new IDs). Make sure you have a backup before importing.
    </p>
  </div>
  
</div>

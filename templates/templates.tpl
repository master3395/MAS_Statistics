<img width="80" alt="{$settingstitle|default:''}" src="../modules/MAS_Statistics/icons/crystalclear/settings.png" title="{$settingstitle|default:''}" style="float:right;" />

<!-- CodeMirror CSS and JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/monokai.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/smarty/smarty.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closebrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/matchbrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/selection/active-line.min.js"></script>
<style>
.CodeMirror {
  border: 1px solid #ddd;
  border-radius: 4px;
  height: auto;
  min-height: 200px;
  font-family: 'Courier New', monospace;
  font-size: 13px;
  line-height: 1.5;
}
.CodeMirror-scroll {
  min-height: 200px;
  max-height: 600px;
}
@media (max-width: 768px) {
  .CodeMirror {
    font-size: 12px;
  }
}
</style>

<table class="stat-admin-panel"><tr><td>

{$startform1}
{*$show*}
	<div class="pageoverflow">
		<p class="pagetext">{$topxtemplatetext}:</p>
		<p class="pageinput">
			<textarea id="topxtemplate" name="topxtemplate" style="display:none;">{$topxtemplate|escape:'html'}</textarea>
			<br/>{$topxtemplatehelp}<br/>{$topxtemplateparams}
		</p>
  </div>
  
  <div class="pageoverflow">
		<p class="pagetext">&nbsp;</p>
		<p class="pageinput">{$submittopx}{$resettopx}</p>
	</div>
{$endform1}

{$startform2}
{*$show*}
	<div class="pageoverflow">
		<p class="pagetext">{$emailtemplatetext}:</p>
		<p class="pageinput">
			<textarea id="emailtemplate" name="emailtemplate" style="display:none;">{$emailtemplate|escape:'html'}</textarea>
			<br/>{$emailtemplatehelp}<br/>{$emailtemplateparams}
		</p>
  </div>
  <div class="pageoverflow">
		<p class="pagetext">&nbsp;</p>
		<p class="pageinput">{$submitemail}{$resetemail}</p>
	</div>
{$endform2}

{$startform3}
	<div class="pageoverflow">
		<p class="pagetext">{$emailfancytext}:</p>
		<p class="pageinput">
			<textarea id="emailtemplate_fancy" name="emailtemplate_fancy" style="display:none;">{$emailtemplate_fancy|escape:'html'}</textarea>
			<br/>{$emailfancyhelp}<br/>{$emailtemplateparams}
		</p>
  </div>
  <div class="pageoverflow">
		<p class="pagetext">&nbsp;</p>
		<p class="pageinput">{$submitemailfancy}{$resetemailfancy}</p>
	</div>
{$endform3}

</td></tr></table>

<script>
(function() {
  // Initialize CodeMirror for TopX template
  var topxEditor = CodeMirror.fromTextArea(document.getElementById('topxtemplate'), {
    mode: 'smarty',
    theme: 'default',
    lineNumbers: true,
    lineWrapping: true,
    indentUnit: 2,
    indentWithTabs: false,
    matchBrackets: true,
    autoCloseBrackets: true,
    styleActiveLine: true,
    foldGutter: true,
    gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter']
  });
  
  // Initialize CodeMirror for Email template
  var emailEditor = CodeMirror.fromTextArea(document.getElementById('emailtemplate'), {
    mode: 'htmlmixed',
    theme: 'default',
    lineNumbers: true,
    lineWrapping: true,
    indentUnit: 2,
    indentWithTabs: false,
    matchBrackets: true,
    autoCloseBrackets: true,
    styleActiveLine: true,
    foldGutter: true,
    gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter']
  });

  var emailFancyEditor = CodeMirror.fromTextArea(document.getElementById('emailtemplate_fancy'), {
    mode: 'htmlmixed',
    theme: 'default',
    lineNumbers: true,
    lineWrapping: true,
    indentUnit: 2,
    indentWithTabs: false,
    matchBrackets: true,
    autoCloseBrackets: true,
    styleActiveLine: true,
    foldGutter: true,
    gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter']
  });
  
  // Update textareas before form submission
  var forms = document.querySelectorAll('form');
  forms.forEach(function(form) {
    form.addEventListener('submit', function() {
      topxEditor.save();
      emailEditor.save();
      emailFancyEditor.save();
    });
  });
  
  // Auto-resize on window resize
  var resizeTimer;
  window.addEventListener('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function() {
      topxEditor.refresh();
      emailEditor.refresh();
      emailFancyEditor.refresh();
    }, 250);
  });
})();
</script>
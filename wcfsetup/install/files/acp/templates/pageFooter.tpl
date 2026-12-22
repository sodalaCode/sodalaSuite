<footer id="pageFooter" class="pageFooter">
	{if !$errorField|empty || !$errorType|empty}
		<!--
			DEBUG: FORM_VALIDATION_FAILED
			
			errorField: {if $errorField|empty}(empty){else}{$errorField|print_r:true}{/if}
			
			errorType: {if $errorType|empty}(empty){else}{$errorType|print_r:true}{/if}
		
		-->
	{/if}
	
	{hascontent}
		<div id="pageFooterCopyright" class="pageFooterCopyright">
			<div class="layoutBoundary">
				{content}
					{event name='footerContents'}

					{if ENABLE_BENCHMARK}{include file='shared_benchmark' sandbox=true}{/if}
					
					{event name='copyright'}
				{/content}
			</div>
		</div>
	{/hascontent}
</footer>

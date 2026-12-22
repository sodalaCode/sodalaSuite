{foreach from=$optionTree item='category'}
	<section class="section">
		<header class="sectionHeader">
			<h2 class="sectionTitle">{'wcf.user.option.category.'|concat:$category[object]->categoryName|phrase}</h2>
			{hascontent}<p class="sectionDescription">{content}{lang __optional=true}wcf.user.option.category.{$category[object]->categoryName}.description{/lang}{/content}</p>{/hascontent}
		</header>
		
		{include file='optionFieldList' options=$category[options] langPrefix='wcf.user.option.'}
	</section>
{/foreach}

<form $AttributesHTML class="search-form search-results-form">
	<div class="search-form-inner">
		<% loop $Fields %>
			$FieldHolder
		<% end_loop %>
		<div class="form-action">
		<% if $Actions %><% loop $Actions %>
			$Field
		<% end_loop %><% end_if %>
		</div>
	</div>
	<% if $Message %>
	<p id="{$FormName}_error" class="message $MessageType">$Message</p>
	<% else %>
	<p id="{$FormName}_error" class="message $MessageType" style="display: none"></p>
	<% end_if %>
</form>
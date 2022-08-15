<div class="form-item form-search-wrapper">
  <label for="$ID">$Title<% if $getAttribute('required') %> <abbr title="Required">*</abbr><% end_if %></label>
    $Field
  <% if $Description %>
    <div id="$ID-description" class="description">
      $Description
    </div>
  <% end_if %>
</div>

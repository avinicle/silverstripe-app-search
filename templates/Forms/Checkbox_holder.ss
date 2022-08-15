<div class="form-checkbox form-item toggle ">
    <label for="$ID">
        <input id="Form_SearchForm_includeDocs"
               class="edit-checkbox"
               name="includeDocs"
               type="checkbox"
               value="yes"
        <% if $getAttribute('checked') %> checked<% end_if %>
        >
        <svg width="100" height="100" viewbox="0 0 100 100" aria-hidden="true" focusable="false">
            <!-- The background -->
            <path class="checkbox-bg" fill="none" stroke="currentColor" stroke-width="10" stroke-miterlimit="3.2821" d="M93,83c0,5.5-4.5,10-10,10H17c-5.5,0-10-4.5-10-10V17c0-5.5,4.5-10,10-10h66c5.5,0,10,4.5,10,10V83z" />
            <!-- The checkmark-->
            <polyline class="checkbox-checkmark" fill="none" stroke="currentColor" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" points="21,50 40.4,68.7 79,31.3" />
        </svg>
        <span>$Title</span>
    </label>
</div>

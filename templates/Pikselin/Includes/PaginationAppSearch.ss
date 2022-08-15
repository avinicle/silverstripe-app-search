<div class="pagination-container">
    <nav role="navigation" aria-label="Pagination">
        <ul class="pagination no-bullets">
            <% loop $Info.Pagination %>
                <li<% if $Class %> class="$Class"<% end_if %>>
                    <% if $Active %>
                        <span>$PageNumber<span class="visuallyhidden">(current)</span></span>
                    <% else_if $Class="disabled" %>
                        <span><span aria-hidden="true">&hellip;</span></span>
                    <% else %>
                        <a href="$Link" aria-label="$Label" title="$Label">$PageNumber</a>
                    <% end_if %>
                </li>
            <% end_loop %>
        </ul>
    </nav>
</div>

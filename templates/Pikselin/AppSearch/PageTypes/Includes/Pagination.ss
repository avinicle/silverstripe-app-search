<% if $MoreThanOnePage %>
    <div class="pagination-container hide-on-reset">
        <nav role="navigation" aria-label="Pagination">
          <ul class="pagination no-bullets">
            <% if $NotFirstPage %>
            <li>
                <a class="prev" aria-label="View previous page of results" href="$PrevLink" title="View previous page of results">
                    &laquo;
                </a>
            </li>
            <% end_if %>
            <% loop $PaginationSummary(4) %>
                <% if $CurrentBool %>
                <li class="active">
                    <span>$PageNum <span class="visually-hidden"><%t CWP_Pagination.CURRENT_LABEL "(current)" %></span></span>
                </li>
                <% else %>
                    <% if $PageNum %>
                        <li>
                          <a href="$Link" aria-label='<%t CWP_Pagination.PageNum "View page {PageNum} of results" PageNum=$PageNum %>' title='<%t CWP_Pagination.PageNum "View page {PageNum} of results" PageNum=$PageNum %>' class="go-to-page">$PageNum</a>
                        </li>
                    <% else %>
                        <li class="disabled">
                          <span><span aria-hidden="true">&hellip;</span></span>
                        </li>
                    <% end_if %>
                <% end_if %>
            <% end_loop %>
            <% if $NotLastPage %>
                <li>
                    <a class="next" href="$NextLink" aria-label="View next page of results" title="View next page of results">
                        &raquo;
                    </a>
                </li>
            <% end_if %>
          </ul>
        </nav>
    </div>
<% end_if %>


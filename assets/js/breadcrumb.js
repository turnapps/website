function createBreadCrumbItem(href, text, isCurrentPage) {
        const li = document.createElement("li");
        li.classList.add("breadcrumb-item");
        li.setAttribute("itemprop", "itemListElement");
        li.setAttribute("itemscope", "");
        li.setAttribute("itemtype", "https://schema.org/ListItem");
        if (isCurrentPage) {
            li.innerHTML = `<span>${text}</span>`;
            li.classList.add("active");
            li.setAttribute("aria-current", "page");
        } else {
            const a = document.createElement("a");
            a.href = href;
            a.textContent = text;
            a.setAttribute("itemprop", "item");
            li.appendChild(a);
        }
        return li;
}

function formatText(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

document.addEventListener("DOMContentLoaded", function() {
    const breadCrumbList = document.querySelector(".breadcrumb-list");
    if (!breadCrumbList) return;
    breadCrumbList.setAttribute("itemscope", "");
    breadCrumbList.setAttribute("itemtype", "https://schema.org/BreadcrumbList");
    const pathSegment = window.location.pathname
    .split("/")
    .filter(Boolean);
    const homeItem = createBreadCrumbItem("/", "Home", false);
    breadCrumbList.appendChild(homeItem);
    var currentPath = '';
    pathSegment.forEach((segment, index) => {
        currentPath += "/" + segment;
        
        var text = segment.replace(/-/g, " ").replace(/\.shtml/i, "").replace(/\.php/i, "");
        const isLast = index === pathSegment.length - 1;
        const item = createBreadCrumbItem(currentPath, formatText(text), isLast);
        breadCrumbList.appendChild(item);
    });
});
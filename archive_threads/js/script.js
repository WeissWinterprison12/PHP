document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("searchInput");
    const suggestions = document.getElementById("searchSuggestions");

    searchInput.addEventListener("focus", () => {
        suggestions.style.display = "block";
    });

    document.addEventListener("click", (event) => {
        if (!event.target.closest(".search-bar")) {
            suggestions.style.display = "none";
        }
    });

    const form = document.querySelector(".search-form");
    form.addEventListener("submit", (e) => {
        const query = searchInput.value.trim();
        if (!query) {
            e.preventDefault(); 
        }
    });
});

    //forheader
const searchInput = document.getElementById("searchInput");
const searchSuggestions = document.getElementById("searchSuggestions");

searchInput.addEventListener("focus", () => {
  searchSuggestions.style.display = "block";
});

searchInput.addEventListener("blur", () => {
  setTimeout(() => {
    searchSuggestions.style.display = "none";
  }, 200);
});

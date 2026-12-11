(function () {
  "use strict";

  /**
   * Debounce timer.
   */
  const DEBOUNCE_DELAY = 350;

  /**
   * Initialize a FAQ instance.
   *
   * @param {HTMLElement} root FAQ wrapper.
   */
  function initializeFAQ(root) {
    if (!root || root.dataset.sfkbInitialized === "true") {
      return;
    }

    root.dataset.sfkbInitialized = "true";

    const config = window.SFKB_Ajax || {};

    const results = root.querySelector("[data-sfkb-results]");

    const pagination = root.querySelector("[data-sfkb-pagination]");

    const searchInput = root.querySelector("[data-sfkb-search]");

    const clearButton = root.querySelector("[data-sfkb-clear]");

    const resultCount = root.querySelector("[data-sfkb-result-count]");

    const loading = root.querySelector("[data-sfkb-loading]");

    const errorBox = root.querySelector("[data-sfkb-error]");

    const filterButtons = Array.from(
      root.querySelectorAll("[data-sfkb-category]"),
    );

    if (!results || !pagination || !config.ajaxUrl || !config.nonce) {
      return;
    }

    let selectedCategory = "all";

    let currentPage = 1;

    let debounceTimer = null;

    let requestController = null;

    let requestNumber = 0;

    /**
     * Collapse all FAQ items.
     *
     * This runs after initial rendering
     * and whenever AJAX replaces the results.
     */
    function initializeAccordions() {
      const items = results.querySelectorAll("[data-sfkb-item]");

      items.forEach(function (item) {
        const button = item.querySelector(".sfkb-question");

        const answer = item.querySelector(".sfkb-answer");

        if (!button || !answer) {
          return;
        }

        button.setAttribute("aria-expanded", "false");

        answer.hidden = true;

        item.classList.remove("is-open");
      });
    }

    /**
     * Update active category button.
     *
     * @param {string} category Selected category.
     */
    function updateCategoryButtons(category) {
      filterButtons.forEach(function (button) {
        const isActive = button.dataset.sfkbCategory === category;

        button.classList.toggle("is-active", isActive);

        button.setAttribute("aria-pressed", isActive ? "true" : "false");
      });
    }

    /**
     * Display loading state.
     *
     * @param {boolean} active Loading state.
     */
    function setLoading(active) {
      root.setAttribute("aria-busy", active ? "true" : "false");

      root.classList.toggle("is-loading", active);

      if (loading) {
        loading.hidden = !active;
      }
    }

    /**
     * Handle FAQ accordion click.
     *
     * @param {HTMLElement} button Clicked button.
     */
    function toggleAccordion(button) {
      const item = button.closest("[data-sfkb-item]");

      if (!item) {
        return;
      }

      const answer = item.querySelector(".sfkb-answer");

      if (!answer) {
        return;
      }

      const isOpen = button.getAttribute("aria-expanded") === "true";

      const singleOpen = root.dataset.singleOpen === "1";

      if (isOpen) {
        button.setAttribute("aria-expanded", "false");

        answer.hidden = true;

        item.classList.remove("is-open");

        return;
      }

      // Close other FAQ items if required.
      if (singleOpen) {
        results
          .querySelectorAll("[data-sfkb-item]")
          .forEach(function (otherItem) {
            if (otherItem === item) {
              return;
            }

            const otherButton = otherItem.querySelector(".sfkb-question");

            const otherAnswer = otherItem.querySelector(".sfkb-answer");

            if (otherButton && otherAnswer) {
              otherButton.setAttribute("aria-expanded", "false");

              otherAnswer.hidden = true;

              otherItem.classList.remove("is-open");
            }
          });
      }

      // Open selected FAQ.
      button.setAttribute("aria-expanded", "true");

      answer.hidden = false;

      item.classList.add("is-open");
    }

    /**
     * Send AJAX request.
     *
     * @param {number} page Requested page.
     */
    async function loadFAQs(page) {
      // Cancel previous request.
      if (requestController) {
        requestController.abort();
      }

      requestController = new AbortController();

      const currentRequest = ++requestNumber;

      currentPage = Math.max(1, Number(page) || 1);

      setLoading(true);

      if (errorBox) {
        errorBox.hidden = true;

        errorBox.textContent = "";
      }

      // Prepare request.
      const formData = new FormData();

      formData.append("action", config.action || "sfkb_search_faqs");

      formData.append("nonce", config.nonce);

      formData.append("search", searchInput ? searchInput.value.trim() : "");

      formData.append("category", selectedCategory);

      formData.append("base_categories", root.dataset.baseCategories || "");

      formData.append("page", currentPage);

      formData.append("per_page", root.dataset.perPage || 10);

      formData.append("featured_only", root.dataset.featuredOnly || "0");

      formData.append("show_featured", root.dataset.showFeatured || "0");

      formData.append("group_by_category", root.dataset.groupByCategory || "0");

      formData.append("orderby", root.dataset.orderby || "priority");

      formData.append("order", root.dataset.order || "ASC");

      try {
        const response = await fetch(config.ajaxUrl, {
          method: "POST",

          body: formData,

          credentials: "same-origin",

          signal: requestController.signal,
        });

        const json = await response.json();

        // Ignore an outdated request.
        if (currentRequest !== requestNumber) {
          return;
        }

        if (!response.ok || !json.success) {
          const message =
            json.data && json.data.message
              ? json.data.message
              : window.SFKB_L10n?.error || "Unable to load FAQs.";

          throw new Error(message);
        }

        const data = json.data;

        // Replace FAQ results.
        results.innerHTML = data.results_html || "";

        // Replace pagination.
        pagination.innerHTML = data.pagination_html || "";

        // Update result count.
        if (resultCount) {
          resultCount.textContent = data.result_count || "";
        }

        // Initialize newly inserted accordions.
        initializeAccordions();

        // Update clear search button.
        if (clearButton && searchInput) {
          clearButton.hidden = searchInput.value.trim() === "";
        }
      } catch (error) {
        // Ignore aborted requests.
        if (error.name === "AbortError") {
          return;
        }

        if (currentRequest !== requestNumber) {
          return;
        }

        if (errorBox) {
          errorBox.textContent =
            error.message || window.SFKB_L10n?.error || "Unable to load FAQs.";

          errorBox.hidden = false;
        }

        console.error("SFKB AJAX error:", error);
      } finally {
        if (currentRequest === requestNumber) {
          setLoading(false);
        }
      }
    }

    /**
     * Debounced search.
     */
    function scheduleSearch() {
      clearTimeout(debounceTimer);

      debounceTimer = setTimeout(function () {
        loadFAQs(1);
      }, DEBOUNCE_DELAY);
    }

    /**
     * Search input event.
     */
    if (searchInput) {
      searchInput.addEventListener("input", function () {
        if (clearButton) {
          clearButton.hidden = searchInput.value.trim() === "";
        }

        scheduleSearch();
      });
    }

    /**
     * Clear search button.
     */
    if (clearButton && searchInput) {
      clearButton.addEventListener("click", function () {
        clearTimeout(debounceTimer);

        searchInput.value = "";

        clearButton.hidden = true;

        searchInput.focus();

        loadFAQs(1);
      });
    }

    /**
     * Delegated click events.
     *
     * These continue working even after AJAX
     * replaces the result HTML.
     */
    root.addEventListener("click", function (event) {
      // Accordion.
      const questionButton = event.target.closest(".sfkb-question");

      if (questionButton && results.contains(questionButton)) {
        toggleAccordion(questionButton);

        return;
      }

      // Category filter.
      const categoryButton = event.target.closest("[data-sfkb-category]");

      if (categoryButton && root.contains(categoryButton)) {
        selectedCategory = categoryButton.dataset.sfkbCategory || "all";

        updateCategoryButtons(selectedCategory);

        loadFAQs(1);

        return;
      }

      // Pagination.
      const pageButton = event.target.closest("[data-sfkb-page]");

      if (
        pageButton &&
        pagination.contains(pageButton) &&
        !pageButton.disabled
      ) {
        const page = Number(pageButton.dataset.sfkbPage);

        if (Number.isInteger(page) && page >= 1) {
          loadFAQs(page);

          // Bring results into view.
          results.scrollIntoView({
            behavior: "smooth",
            block: "start",
          });
        }
      }
    });

    // Initialize initial server-rendered accordion.
    initializeAccordions();
  }

  /**
   * Initialize all shortcode instances.
   */
  function initializeAllFAQs() {
    document.querySelectorAll("[data-sfkb-root]").forEach(function (root) {
      initializeFAQ(root);
    });
  }

  // DOM initialization.
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeAllFAQs);
  } else {
    initializeAllFAQs();
  }
})();

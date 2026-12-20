/* Interactive behavior shared by the form and confirmation page. */
(function ($) {
  "use strict";

  $(function () {
    var themeKey = "techConnectTheme";
    var $body = $("body");
    var $themeToggle = $(".theme-toggle");

    function setTheme(theme) {
      var isDark = theme === "dark";
      $body.toggleClass("dark-mode", isDark);
      $themeToggle.attr("aria-pressed", isDark ? "true" : "false");
      $themeToggle.attr("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
      $themeToggle.find(".theme-label").text(isDark ? "Light mode" : "Dark mode");
      $themeToggle.find(".theme-icon").text(isDark ? "☼" : "◐");
    }

    try {
      setTheme(window.localStorage.getItem(themeKey) === "dark" ? "dark" : "light");
    } catch (error) {
      console.warn("The saved theme preference could not be read.", error);
      setTheme("light");
    }

    $themeToggle.on("click", function () {
      var nextTheme = $body.hasClass("dark-mode") ? "light" : "dark";
      setTheme(nextTheme);
      try {
        window.localStorage.setItem(themeKey, nextTheme);
      } catch (error) {
        console.warn("The theme preference could not be saved.", error);
      }
    });

    var $form = $(".application-form");
    if (!$form.length) {
      return;
    }

    var $statement = $("#statement");
    var $charCount = $("#char-count");
    var $formSections = $(".form-section");
    var $progressItems = $(".progress-item");

    function updateCounter() {
      $charCount.text($statement.val().length);
    }

    function setFieldError(name, message) {
      $("#" + name + "-error").text(message);
      var $control = $("#" + name);
      if ($control.length) {
        $control.toggleClass("has-error", Boolean(message));
      } else {
        $form.find('[name="' + name + '"], [name="' + name + '[]"]').closest("fieldset").toggleClass("has-error", Boolean(message));
      }
    }

    function clearFieldError(name) {
      setFieldError(name, "");
    }

    function firstInvalidElement(invalidFields) {
      var first = invalidFields[0];
      if (first === "gender" || first === "kit_size") {
        return $form.find('[name="' + first + '"]').first();
      }
      if (first === "skills") {
        return $form.find('[name="skills[]"]').first();
      }
      if (first === "agreement") {
        return $("#agreement");
      }
      return $("#" + first);
    }

    function validateField(name) {
      var value = "";
      var message = "";

      if (name === "gender" || name === "kit_size") {
        value = $form.find('[name="' + name + '"]:checked').val() || "";
        if (!value) {
          message = name === "gender" ? "Please select a gender option." : "Please select a kit size.";
        }
      } else if (name === "skills") {
        if (!$form.find('[name="skills[]"]:checked').length) {
          message = "Select at least one technical skill.";
        }
      } else if (name === "agreement") {
        if (!$("#agreement").is(":checked")) {
          message = "Please confirm the declaration to continue.";
        }
      } else {
        value = $.trim($("#" + name).val() || "");
        if (!value) {
          message = "This field is required.";
        } else if (name === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
          message = "Enter a valid email address.";
        } else if (name === "phone" && !/^[0-9]{10}$/.test(value)) {
          message = "Enter a 10-digit phone number.";
        } else if (name === "dob" && new Date(value + "T00:00:00") > new Date()) {
          message = "Date of birth cannot be in the future.";
        }
      }

      setFieldError(name, message);
      return !message;
    }

    var fieldNames = [
      "full_name", "email", "phone", "dob", "gender", "address",
      "usn", "college", "branch", "semester", "track", "skills",
      "kit_size", "statement", "agreement"
    ];

    $statement.on("input", updateCounter);
    updateCounter();

    $form.on("input change", ".field-control, input[type='radio'], input[type='checkbox']", function () {
      var name = $(this).attr("name");
      if (name === "skills[]") {
        name = "skills";
      }
      if (name === "agreement") {
        name = "agreement";
      }
      if (name && $("#" + name + "-error").length) {
        validateField(name);
      }
    });

    $form.on("submit", function (event) {
      var invalidFields = [];
      $.each(fieldNames, function (index, name) {
        if (!validateField(name)) {
          invalidFields.push(name);
        }
      });

      if (invalidFields.length) {
        event.preventDefault();
        var $firstInvalid = firstInvalidElement(invalidFields);
        $("html, body").stop().animate({
          scrollTop: Math.max(0, $firstInvalid.offset().top - 100)
        }, 350, function () {
          $firstInvalid.trigger("focus");
        });
      }
    });

    $form.on("reset", function (event) {
      if (!window.confirm("Are you sure you want to clear all form details?")) {
        event.preventDefault();
        return;
      }
      window.setTimeout(function () {
        $.each(fieldNames, function (index, name) {
          clearFieldError(name);
        });
        updateCounter();
      }, 0);
    });

    if ("IntersectionObserver" in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var id = entry.target.id.replace("-section", "");
            $progressItems.removeClass("is-current").filter('[data-section="' + id + '"]').addClass("is-current");
          }
        });
      }, { rootMargin: "-25% 0px -65% 0px" });
      $formSections.each(function () {
        observer.observe(this);
      });
    }
  });
})(jQuery);

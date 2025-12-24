const contactForm = document.querySelector("#contactForm");
document.addEventListener("DOMContentLoaded", async function() {
	try {
		const response = await fetch("/apis/csrf-token.php");
		if (!response.ok) {
			throw new Error("Server returned an error.");
		}
		const CSRFToken = await response.text();
		const hiddenField = document.querySelector("#contactCsrfToken");
		if (hiddenField) {
		hiddenField.value = CSRFToken;
		} else {
			throw new Error("CSRF token element is does not exist.");
		}
	} catch (error) {
		console.error("Failed to get CSRF token: " + error);
	}
});
contactForm.addEventListener("submit", async function(event) {
	event.preventDefault();
	const submitButton = document.querySelector("#contactFormSubmitButton");
	submitButton.disabled = true;
	submitButton.textContent = "Submitting...";
	const errorMessage = document.querySelector("#contactFormErrorMessage");
	errorMessage.textContent = "";
	errorMessage.classList.remove("alert-danger", "alert-success");
	try {
		const formData = new FormData(contactForm);
		const response = await fetch(
			"/apis/contact-submit.php",
			{
				method: "POST",
				body: formData
			}
		);
		if (response.ok) {
			document.querySelector("#contactFormErrorMessage").textContent = "Thanks for submitting! it has sent.";
			document.querySelector("#contactFormErrorMessage").classList.add("alert-success");
		} else {
			document.querySelector("#contactFormErrorMessage").textContent = "Something went wrong. please try later.";
			document.querySelector("#contactFormErrorMessage").classList.add("alert-danger");
		}
		const ResponseJSON = await response.json();
		contactForm.reset();
		return ResponseJSON;
	} catch (error) {
			document.querySelector("#contactFormErrorMessage").textContent = "Something went wrong. please try later.";
			document.querySelector("#contactFormErrorMessage").classList.add("alert-danger");
	} finally {
	const submitButton = document.querySelector("#contactFormSubmitButton");
	submitButton.disabled = false;
	submitButton.textContent = "Submit";
	}
});
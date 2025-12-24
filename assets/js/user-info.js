async function getUserInfo() {
    try {
        const response = await fetch('/apis/user-info.php');
        
        const data = await response.json();

        if (!data) {
			appendToAccountMenu("Not logged in", "/user/login");
			const elm = document.createElement("li");
			const hr = document.createElement("hr");
			hr.classList.add("dropdown-divider");
			elm.appendChild(hr);
			document.querySelector("#accountMenu").appendChild(elm);
            appendToAccountMenu("Login", "/user/login");
            appendToAccountMenu("Sign up", "/user/signup");
			document.querySelector("#accountAvatar").src = "/contents/images/no-profile-picture.jpg";
			document.querySelector("#accountAvatar").alt = "Not logged in";
			document.querySelector("#accountAvatarLink").href = "/user/login";
            return;
        }
        const { id, name, display_name, avatar, role } = data;
		
		appendToAccountMenu(display_name, "/user/my-profile");
		const elm2 = document.createElement("li");
		const hr2 = document.createElement("hr");
		hr2.classList.add("dropdown-divider");
		elm2.appendChild(hr2);
		document.querySelector("#accountMenu").appendChild(elm2);
		document.querySelector("#accountAvatar").src = avatar;
		document.querySelector("#accountAvatarLink").href = "/user/my-profile";
		document.querySelector("#accountAvatar").alt = display_name;
		appendToAccountMenu("My Profile", "/user/my-profile");
		if (role == "admin") {
			appendToAccountMenu("Admin", "/admin");
		}
		appendToAccountMenu("Logout", "/user/login?action=logout");
    } catch (error) {
        console.error("Failed to get user information: ", error);
    }
}

function appendToAccountMenu(name, url) {
	const elm = document.createElement("li");
	const accountMenu = document.querySelector("#accountMenu");
	const a = document.createElement("a");
	a.href = url;
	a.classList.add("dropdown-item");
	a.textContent = name;
	elm.appendChild(a);
	accountMenu.appendChild(elm);
}

getUserInfo();

const mediaQuery = window.matchMedia('(max-width: 768px)');
if (mediaQuery.matches) {
	document.querySelector("#accountDropDown").classList.remove("dropstart");
	document.querySelector("#accountDropDown").classList.remove("text-end");
	//document.querySelector("#accountDropDown").classList.add("dropend");
}
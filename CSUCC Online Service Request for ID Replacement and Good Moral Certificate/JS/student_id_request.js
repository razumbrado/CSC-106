const modal = document.getElementById("addRequestModal");
const openBtn = document.getElementById("openModalBtn");
const closeBtn = document.getElementById("closeModalBtn");

openBtn.onclick = () => modal.style.display = "flex";
closeBtn.onclick = () => modal.style.display = "none";

function viewDetails(data) {
  const modal = document.getElementById("viewModal");
  const details = document.getElementById("requestDetails");
  const editForm = document.getElementById("editForm");

  // Only show Middle Name if it exists
  const middleNameHTML = data.middleName && data.middleName.trim() !== ""
    ? `<p><strong>Middle Name:</strong> ${data.middleName}</p>`
    : "";

  details.innerHTML = `
    <p><strong>ID Number:</strong> ${data.idNumber}</p>
    <p><strong>First Name:</strong> ${data.firstName}</p>
    ${middleNameHTML}
    <p><strong>Last Name:</strong> ${data.lastName}</p>
    <p><strong>Application Date:</strong> ${data.applicationDate}</p>
    <p><strong>School Year:</strong> ${data.schoolYear}</p>
    <p><strong>Semester:</strong> ${data.semester}</p>
    <p><strong>Program:</strong> ${data.program}</p>
    <p><strong>Year Level:</strong> ${data.yearLevel}</p>
    <p><strong>Type of Request:</strong> ${data.typeOfRequest}</p>
    <p><strong>Reason:</strong> ${data.reason}</p>
    <p><strong>Charges:</strong> ${data.charges ? data.charges : "Not yet set by OSAS"}</p>
    <p><strong>Note:</strong> ${data.note}</p>
  `;

  // Fill edit form values
  document.getElementById("edit_id").value = data.id;
  document.getElementById("edit_schoolYear").value = data.schoolYear;
  document.getElementById("edit_semester").value = data.semester;
  document.getElementById("edit_program").value = data.program;
  document.getElementById("edit_yearLevel").value = data.yearLevel;
  document.getElementById("edit_typeOfRequest").value = data.typeOfRequest;
  document.getElementById("edit_reason").value = data.reason;

  modal.style.display = "flex";
  modal.classList.add("show");
  editForm.style.display = "none";

  // Edit button toggle
  document.getElementById("editBtn").onclick = () => {
    editForm.style.display = editForm.style.display === "none" ? "block" : "none";
  };

  // Delete button confirmation
  document.getElementById("deleteBtn").onclick = () => {
    if (confirm("Are you sure you want to delete this request?")) {
      window.location.href = "student_delete_request.php?id=" + data.id;
    }
  };
}

function closeViewModal() {
  const modal = document.getElementById("viewModal");
  modal.classList.remove("show");
  setTimeout(() => modal.style.display = "none", 200);
}

function openEditModal(data) {
  const modal = document.getElementById("editRequestModal");

  document.getElementById("edit_id").value = data.id;
  document.getElementById("edit_schoolYear").value = data.schoolYear;
  document.getElementById("edit_semester").value = data.semester;
  document.getElementById("edit_program").value = data.program;
  document.getElementById("edit_yearLevel").value = data.yearLevel;
  document.getElementById("edit_typeOfRequest").value = data.typeOfRequest;
  document.getElementById("edit_reason").value = data.reason;

  modal.style.display = "flex";
}

function closeEditModal() {
  document.getElementById("editRequestModal").style.display = "none";
}

function confirmDelete(id) {
  if (confirm("Are you sure you want to delete this request?")) {
    window.location.href = "student_delete_request.php?id=" + id;
  }
}

  // Check if the URL has ?updated=1
  function showNotification(message, type = "success") {
  const notif = document.createElement("div");
  notif.className = `notification ${type}`;
  notif.textContent = message;
  document.body.appendChild(notif);

  setTimeout(() => {
    notif.classList.add("show");
  }, 100);

  // Auto-hide after 3 seconds
  setTimeout(() => {
    notif.classList.remove("show");
    setTimeout(() => notif.remove(), 300);
  }, 3000);
}

// Show based on URL params
const params = new URLSearchParams(window.location.search);
if (params.get("updated") === "1") {
  showNotification("✅ Request successfully updated!");
  window.history.replaceState({}, document.title, window.location.pathname);
}

if (params.get("success") === "1") {
  showNotification("✔ Request submitted successfully!");
  window.history.replaceState({}, document.title, window.location.pathname);
}

function handleEdit(data) {
  if (data.osas_status && data.osas_status.toLowerCase() === "completed") {
    showNotification("⚠ Cannot edit request once the Osas marked the status completed.", "error");
  } else {
    openEditModal(data);
  }
}

function handleDelete(data) {
  if (data.osas_status && data.osas_status.toLowerCase() === "completed") {
    showNotification("⚠ Cannot delete request once the Osas marked the status completed.", "error");
  } else {
    confirmDelete(data.id);
  }
}


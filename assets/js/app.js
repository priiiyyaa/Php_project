const roleSelector = document.getElementById('roleSelector');
const teacherFields = document.querySelector('.teacher-fields');
const studentFields = document.querySelector('.student-fields');
const departmentField = document.getElementById('departmentField');
const courseField = document.getElementById('courseField');
const rollnoField = document.getElementById('rollnoField');
const yearField = document.getElementById('yearField');

function syncRegistrationFields() {
    if (!roleSelector) {
        return;
    }

    const selectedRole = roleSelector.value;
    const isTeacher = selectedRole === 'teacher';
    const isStudent = selectedRole === 'student';

    teacherFields?.classList.toggle('hidden', !isTeacher);
    studentFields?.classList.toggle('hidden', !isStudent);

    if (departmentField) {
        departmentField.required = isTeacher;
    }

    if (courseField && rollnoField && yearField) {
        courseField.required = isStudent;
        rollnoField.required = isStudent;
        yearField.required = isStudent;
    }
}

roleSelector?.addEventListener('change', syncRegistrationFields);
syncRegistrationFields();

document.querySelectorAll('.edit-toggle').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.target);
        if (target) {
            target.classList.toggle('hidden');
        }
    });
});

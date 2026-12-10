(() => {
    const form = document.getElementById('serviceRequestForm');
    const serviceSelect = document.getElementById('requestedService');
    if (!form || !serviceSelect) return;

    const placementFields = document.getElementById('placementApplicationFields');
    const institutionInput = document.getElementById('institutionName');
    const institutionLabel = document.getElementById('institutionNameLabel');
    const preferredDateLabel = document.getElementById('preferredDateLabel');
    const supportingDocumentLabel = document.getElementById('supportingDocumentLabel');
    const supportingDocumentHelp = document.getElementById('supportingDocumentHelp');
    const problemDescriptionLabel = document.getElementById('problemDescriptionLabel');
    const problemDescription = document.getElementById('problemDescription');
    const requestFormIntro = document.getElementById('requestFormIntro');
    const placementNotice = document.getElementById('placementApplicationNotice');
    const submitButton = document.getElementById('submitRequestButton');
    const requestFormBadge = document.getElementById('requestFormBadge');
    const requestFormHeading = document.getElementById('requestFormHeading');

    function updatePlacementFields() {
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        const isPlacement = selectedOption && selectedOption.dataset.serviceSlug === 'student-apprenticeship-industrial-training';

        placementFields.hidden = !isPlacement;
        placementFields.querySelectorAll('input, select, textarea').forEach((field) => {
            field.disabled = !isPlacement;
            field.required = isPlacement && field.dataset.placementRequired === 'true';
        });
        institutionInput.required = isPlacement;
        institutionLabel.textContent = isPlacement ? 'School / Educational Institution *' : 'Institution / Organization';
        institutionInput.placeholder = isPlacement ? 'e.g. Konso TVET College' : 'e.g. Konso Zone public office';
        preferredDateLabel.textContent = isPlacement ? 'Preferred Placement Start Date' : 'Preferred Date of Service';
        supportingDocumentLabel.textContent = isPlacement ? 'CV or Student Introduction Letter (PDF, DOCX, ZIP)' : 'Supporting Document (PDF, DOCX, ZIP)';
        supportingDocumentHelp.textContent = isPlacement
            ? 'Optional. Attach a CV or official student introduction letter. Maximum file size: 10 MB.'
            : 'Maximum file size: 10 MB.';
        problemDescriptionLabel.textContent = isPlacement ? 'Motivation and Learning Goals *' : 'Support Needed and Relevant Details *';
        problemDescription.placeholder = isPlacement
            ? 'Explain why you are seeking this placement and what skills or learning goals you hope to pursue...'
            : 'Describe the support needed, the relevant issue or system, and any useful location or technical details...';
        requestFormIntro.hidden = isPlacement;
        placementNotice.hidden = !isPlacement;
        requestFormBadge.textContent = isPlacement ? 'Student Placement' : 'New Submission';
        requestFormHeading.textContent = isPlacement
            ? 'Apply for Student Apprenticeship or Industrial Training'
            : 'Submit a Service Request';
        submitButton.textContent = isPlacement ? 'Submit Placement Application' : 'Submit Service Request';
    }

    serviceSelect.addEventListener('change', updatePlacementFields);
    updatePlacementFields();
})();

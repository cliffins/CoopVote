> Historical manual: this file predates the December 2026 profile, precinct, CSV-address, ballot-printing and scheduling changes. Consult RELEASE_NOTES.md and DEPLOYMENT_RELEASE.md for the current release differences.

# CoopVote User Manual

Version 1.1 • 11 November 2026 (Asia/Manila)

For administrators and registered voters

System address: https://coopvote.ludom.app/login.php

This manual describes the interface and rules in the project source reviewed on the date above. Available actions depend on your account and the election's status. Contact the cooperative office if your screen reports a restriction.

## Contents

1. Before you begin
2. Log in to the system
3. Register and manage voters
4. Create and manage elections
5. Cast your vote
6. View election results
7. Troubleshooting and assistance
8. Quick checklists

## 1. Before you begin

Use Google Chrome or Microsoft Edge with an internet connection. Have your username or Member ID and password ready. Voters receive their account details from the cooperative office; there is no public self-registration form in the current interface.

Administrators register voters, prepare candidates and elections, review election approvals, and release results. Voters review elections and candidates, submit their own ballots, save receipts, and view eligible published results.

Use the sidebar to move between screens. On a small screen, select the menu icon to show the sidebar. Always check the election title when more than one election is listed.

## 2. Log in to the system

### 2.1 Sign in

1. Open https://coopvote.ludom.app/login.php.
2. Enter your **Username or Member ID**. Use the account details supplied by the cooperative office.
3. Enter your **Password**. The eye icon lets you check what you typed.
4. Select **Sign In** and wait for the dashboard to open.
5. If you arrived through an election link or QR code, check that the expected election opens after sign-in.

Expected result: you reach the dashboard or requested election page allowed for your account.

### 2.2 Email verification, if requested

Some existing accounts may require email verification. Enter the six-digit code sent to the displayed email address and select **Verify & Continue** if needed. Check your spam folder or use **send it again** if the code does not arrive. Follow the message after verification; membership review may still be required. Contact the office if the application reports that it could not send the code.

### 2.3 Temporary sign-in restriction

After five incorrect-password attempts for an existing account, sign-in is restricted for 15 seconds. If another five incorrect attempts occur after that restriction expires, the next restriction lasts 30 seconds; subsequent episodes last 60 seconds. Wait for the displayed restriction to expire before trying again, even if you now know the correct password. Attempts during the restriction do not extend it. A successful sign-in resets the progression.

### 2.4 Password help and signing out

**Forgot password?** directs you to contact the cooperative office for a reset; it does not open an automatic email-reset form.

After receiving a temporary password, voters should open **My Profile → Change password**, enter the current password, new password, and confirmation, then select **Update password**. Follow the password requirements shown on the form.

Use **Logout** when finished, especially on a shared computer. Keep passwords, verification codes, and downloaded account credentials private.

## 3. Register and manage voters

### 3.1 Add one voter — administrator

Complete registration before opening voting. **Add Voter** and **Import Voters** are unavailable while any election is active; wait until all active elections have closed.

1. Sign in as an administrator and open **Voter Management**.
2. Select **Add Voter**.
3. Enter the required **First Name**, **Last Name**, **Date of Birth**, **Email Address**, and **Address**.
4. Enter a **Member ID** if one has already been assigned. Leave it blank to let the system allocate one.
5. Enter a **Username** if desired. Leave it blank to let the system generate one from the name.
6. Select **Create Account**. Correct any highlighted fields or duplicate-account errors and try again.
7. On **Account Created**, record the member number, username, and temporary password. Use **Copy** if needed, and give these details privately to the correct member.
8. Check the email-delivery message, then select **Done**. Ask the voter to sign in and change the temporary password.

Expected result: the new account is active and appears in the voter list. The temporary password is shown at creation and cannot be displayed again from the normal voter record. Account email delivery depends on the configured mail service.

### 3.2 Import multiple voters — administrator

1. Open **Voter Management → Import Voters**.
2. Download **Excel Template** or **CSV Template**. Keep the template headers and their order unchanged.
3. Enter each voter's details. The import requires first name, last name, email, phone, address, and date of birth. Member ID and username can be generated when left blank. Follow the template's date format.
4. If using Excel, save the completed sheet as a CSV file before uploading; the upload control accepts CSV.
5. Choose the file under **Voter list**, then select **Preview List**.
6. Review the validation messages. Correct errors in the file and upload again, or proceed with valid rows; rows with errors are skipped.
7. Select **Import Valid Voters** and inspect the results.
8. Select **Download Credentials** before starting another import or signing out. The credentials remain available in the current session for 30 minutes.
9. Use **Send / Retry Emails** when available and keep the window open while emails are sending. A sent status means the mail server accepted the message; confirm receipt with the member if necessary.

Keep the downloaded credentials accessible only to the staff distributing accounts. Check the voter list before importing corrected rows to avoid adding the same person twice.

### 3.3 Find or update a voter

Search the voter list by name, Member ID, or email. Use **View** to inspect a record or **Edit** to correct details and select **Save Voter**. Editing also exposes the phone number and account status. Use status changes only when appropriate for that member's eligibility; suspended or inactive accounts cannot use the system normally.

### 3.4 Update a voter's shared profile picture — administrator

1. In **Voter Management**, find the member and select **Edit**.
2. Under **Profile picture**, choose a JPG, PNG, or WebP image up to 2 MB. The image must be at most 6000 pixels per side and 16 megapixels.
3. Check the preview, then select **Save Voter**. Selecting a file alone does not save it.
4. Reopen the voter record to verify the saved picture.

The picture is shared with the voter's account and all of that member's candidacies. The voter receives an in-app profile-update notification identifying the administrator. Changing the picture from Candidate Management has the same shared effect; see section 4.2.1.

### 3.5 View your profile and change your picture — voter

Open **My Profile** to view the profile information available for your account. To change your picture:

1. Select **Change picture** and choose a JPG, PNG, or WebP image within the limits in section 3.4.
2. Check the preview. Select **Upload picture** to save it, or **Cancel** to discard the unsaved selection.
3. Wait for **Your profile picture is saved.** Reopen My Profile or reload the page to verify persistence.

Your saved picture also appears in your candidacies. Open the notification bell to review administrator updates to your profile. If another page still shows the previous picture, finish or cancel any unsaved edits, then reload that page.

## 4. Create and manage elections

Recommended sequence: register voters, create the election, add positions and candidates, obtain approvals, open voting, close voting, then release results.

### 4.1 Create an election — administrator

1. Open **Election Management** and select **New Election**.
2. Enter the **Election Title** and an optional **Description**.
3. Set **Start Date & Time** and **End Date & Time**, with the end later than the start. Confirm the intended voting schedule with your team using the application's displayed times.
4. Check **Election Year**, which is calculated from the start date.
5. Under **Add Positions**, select the positions required for this election.
6. Select **Save Election** and confirm that the election appears in the list.

The election begins as a draft. Saving dates does not by itself open voting. The form displays a read-only status badge with guidance. Use Election Approvals and the election's Activate, Start Now, or Close actions to change its state.

To add a custom position, use **Add Position** in Election Management, choose the election, enter the position name and optional description, and save the position.

### 4.2 Add candidates

1. Open **Candidate Management** and select the intended election. The list shows one election at a time; verify its title before making changes.
2. Select **Add Candidate**. If no positions are available, add them in Election Management first.
3. Use **Find a voter** and **Registered voter** to select the candidate's existing voter account. Use **Register in Voter Management** first if the person is missing.
4. Check the automatically filled **First name** and **Last name**. Correct the underlying voter record in Voter Management if needed.
5. Confirm **Selected election** and choose the **Position**. To nominate someone for another election, close the form and select that election on the main page.
6. Set **Status** to **Active** for a candidate standing in the election. Complete **Year** and **Section** when those fields are displayed; their visibility and required status follow the configured display setting.
7. Add an optional **Platform / Description** and profile picture, then select **Save Candidate**.
8. Verify that the candidate appears under the correct election and position. Repeat for the remaining candidates.

At least one position and one active candidate are required before an election can open. A candidate's eligible voter account can still vote. The candidate form uses the member's name; it has no Age, Department, or Course fields.

### 4.2.1 Add or change a candidate's shared picture

1. In **Candidate Management**, select the election, find the candidate, and select **Edit**.
2. Under **Profile picture**, select **Choose picture**. Use a JPG, PNG, or WebP image up to 2 MB, at most 6000 pixels per side and 16 megapixels.
3. Check the preview and select **Save Candidate**. **Cancel** discards an unsaved selection. The same picture control is available when adding a candidate.
4. Reopen the candidate to verify the saved picture. Reload the member's profile or another candidate list to check the shared picture there.

The saved image is the member's shared profile picture. It updates their voter account and all candidacies, including those in other elections. Saving without choosing a replacement preserves the existing picture. Administrators can also change it through Voter Management, and voters can change their own picture through My Profile. An administrator's saved picture change generates a private in-app notification for that voter.

There is no **Use member photo** button because the picture is already shared. If an already-open page shows the old picture, finish or cancel unsaved edits and reload it.

### 4.2.2 View a larger candidate picture

Select a candidate picture in the administrator's list, grouped cards, or candidate profile, or in the voter's candidate cards or profile. A larger preview opens. Close it with the close button, the Escape key, or a click outside the image dialog. Initials shown when no picture is available do not open an image preview.

### 4.3 Obtain approvals and open voting

1. Open **Election Approvals** and select the intended election.
2. Review the dates, positions, candidates, and configured number of required approvals.
3. Select **Submit for Approval**.
4. Each reviewing administrator signs in with their own account, selects the election, reviews it, and chooses **Approve** or **Reject**. A rejection requires a reason. Each administrator can decide once per request.
5. Wait until the screen shows **Approved to open**. The required number of distinct active administrators must approve, with no rejection or stale review.
6. When the team is ready to begin voting, select **Open Election** and confirm. Election Management also provides **Activate** for a draft or **Start Now** for an upcoming election; these require valid approvals too.
7. Confirm that Election Management shows **Live** and the correct election title.

Opening starts voting immediately, even if the previously entered start time was in the future. Obtain approvals in advance, then open the election at the intended time.

If election details, positions, or candidates change after review, or a request is rejected, resolve the issue and use **Resubmit for Approval**. Collect approvals for the revised request before opening.

### 4.3.1 Reschedule before voting opens

In **Election Management**, an eligible unopened election has a **Reschedule** button. The status badge is informational; approval and election-state controls remain separate.

To postpone an election, select **Reschedule**, enter a future start date and a later end date in Philippine time, then select **Save Election**. The same election keeps its candidates and positions, returns to **Draft**, and records the old and new dates in the audit log. Resubmit it through **Election Approvals** and collect fresh approvals before opening voting.

Rescheduling is rejected after voting opens, including elections with no votes yet, elections with recorded abstentions, and elections with prior opening records. The server checks the current state again when saving. Once voting opens, schedule fields are locked; use the existing Close and Reopen controls.

Election cancellation is not available. Any existing Cancelled records remain readable. The ordinary **Cancel** buttons inside forms dismiss those forms without saving.

### 4.4 Manage an open election

Use **Election Management** to check the election and voting period, and **Vote Monitoring** to review participation. Candidate totals remain unavailable until final release and privacy checks.

The active election panel provides a sign-in QR code and **Copy link** action. Share the correct election link with voters; they still need their own accounts to sign in and cast a ballot.

Use **Edit** only when the application permits changes. Recorded votes and closed-election status restrict edits and deletion. Finish ballot preparation before opening voting.

### 4.5 Close voting

Voting stops when the closing time is reached. To end it earlier:

1. Open **Election Management** and locate the correct live election.
2. Select **Close**.
3. Check the election title and confirm the close action in the dialog.
4. Verify that the election shows **Closed**.

Closing immediately prevents further ballots. It does not automatically publish candidate totals; use the release procedure in section 6.

### 4.6 Reopening and other management actions

An Administrator can reopen a closed election, including one with existing votes or abstentions. Existing ballots and votes are preserved. Members who already submitted a ballot cannot vote again; eligible members who have not voted can participate during the additional voting period.

Submit a reopening request in **Election Approvals**, enter a future closing date and time, collect the required approvals, then select **Reopen Election** using the approved deadline. The integrity check must also pass. The previous signed closing report is retained, results are unpublished while voting resumes, and results must be explicitly released again after the election closes. Cancelled elections cannot be reopened.

Reopening cannot withdraw results that someone already viewed or downloaded. Comparing those results with later results can reveal information about additional votes. Follow the cooperative's approved reopening and result-sharing procedures.

**Unpublish** hides released results again; it does not change stored ballots. **Deletion is blocked once voting opens**, including Live and Closed elections with zero votes. Prior opening history and recorded participation also prevent deletion. Eligible unopened elections retain the Delete option. A successful deletion is recorded in the audit log; if that log entry cannot be saved, the deletion is rolled back. Follow your team's election procedures when managing records.

## 5. Cast your vote

You need an active voter account, an election open for voting, and no previously submitted ballot for that election.

1. Sign in with your own voter account.
2. Open the intended election and check its title. Review **Candidates** if you want to read candidate information before voting.
3. Open **Cast My Vote**.
4. For each position with candidates, select one candidate or choose **Abstain**. Selecting another candidate replaces your selection for that position before submission.
5. Positions with no candidates are left blank automatically. Complete every position that offers choices.
6. Review **Your Selections**. On a smaller screen, use **Show selections** to expand the review list. The submission button becomes available when all required choices are complete.
7. Select **Submit My Vote** to open **Confirm Your Ballot**.
8. Review the confirmation carefully. Select **Go Back** to make changes, or select **Submit My Vote** in the confirmation dialog to send the ballot.
9. Wait for **Vote Submitted!** and note the receipt code.
10. Open **My Vote Receipts** or **View My Receipt**. Use **Print / Save PDF** to print the receipt or save it through your browser's print dialog.

Expected result: a receipt confirms that your ballot was recorded. It contains the election, receipt code, submission time, and voter identification, without listing candidate selections.

Once submitted, your ballot cannot be changed or submitted again for the same election. If a connection problem leaves the outcome uncertain, check My Vote Receipts or reopen the ballot page before trying again. **Vote Already Submitted** means a ballot has already been recorded.

## 6. View election results

### 6.1 Release results — administrator

1. Confirm that voting is closed for the intended election.
2. Open **Reports** and review the election's integrity status. Resolve any reported integrity problem before release.
3. In **Election Management**, select **Release Results** on the correct closed election.
4. Check the success message and confirm that the results status shows **Published**.
5. Open **Election Results** to inspect the available totals by election and position.

Release requires at least five participants and a passing integrity check. Small or revealing position results may remain hidden even after release. A hidden total does not mean zero votes, and privacy suppression does not change stored votes.

### 6.2 View results — voter

1. Sign in with the account used to cast your ballot.
2. Open **Election Results** from the sidebar.
3. Select the intended election if multiple elections are listed.
4. Review the participation summary and select position tabs to inspect available candidate totals and displayed results.

Voters can view published results only for elections in which they cast a ballot. Voting must be closed and an administrator must have released the results. Some position totals may remain hidden for voter privacy.

**Results Pending** or **Voting In Progress** means publication is not yet available. **Results Are For Those Who Voted** means published results exist, but the signed-in account did not participate in those elections. **No Results Available** means there are no results currently available to that account.

## 7. Troubleshooting and assistance

- **Sign-in fails:** recheck the username or Member ID and password. Follow any verification or account-status message. Use Forgot password? for the office-reset instruction.
- **Account is temporarily locked:** wait for the displayed restriction to expire before signing in again; see section 2.3. For suspended or inactive accounts, contact the cooperative office.
- **Picture upload fails:** use a valid JPG, PNG, or WebP within the size and dimension limits. Wait for the save confirmation before leaving the form.
- **An old picture is still displayed:** finish or cancel unsaved edits, then reload the page or reopen the record. A preview alone does not confirm that the picture was saved.
- **Candidate fields differ from this form:** Year and Section appear only when enabled. Age, Department, Course, and Use member photo are not part of the current candidate form.
- **Add Voter or Import Voters is disabled:** registration is blocked while any election is active. If the message says status could not be checked, reconnect or refresh.
- **Import reports errors:** use the provided template, preserve its headers, upload CSV, and correct missing values or duplicates identified in Preview List.
- **Election will not open:** check positions, active candidates, the closing date, and the approval request. Changes after review require fresh approval.
- **No Active Election or Ballot Not Ready:** verify the election link and ask the administrator whether voting is open and the ballot has been configured.
- **Submit My Vote is disabled:** select a candidate or Abstain for every position that has candidates. A ballot with no selectable positions cannot be submitted.
- **Submission outcome is unclear:** check My Vote Receipts and the ballot page after reconnecting. Contact the office if neither confirms the outcome.
- **Results cannot be released:** check that voting is closed, at least five people participated, and the integrity check passed.
- **Results or a position's totals are missing:** check publication and participation eligibility. Some totals remain hidden under the application's privacy rules.

When requesting help, provide the election title, page name, approximate time, and exact error message. Do not include your password, verification code, or candidate selections.

## 8. Quick checklists

### Administrator

- Register voters and distribute credentials before voting opens.
- Create the election and confirm its dates and positions.
- Add candidates and verify their election assignments.
- Submit the completed election for approval and collect the required decisions.
- Open voting at the intended time and share the election link.
- Monitor participation and close voting when appropriate.
- Review integrity, release eligible results, and verify publication.

### Voter

- Sign in and check the election title.
- Review candidates, then choose one candidate or Abstain for each applicable position.
- Review and confirm the ballot once.
- Save the receipt and log out when finished.
- Return to Election Results after publication.

Document maintenance: keep the Markdown and Word copies synchronized. Review this manual whenever login, registration, candidate/profile pictures, approval, ballot, or result-publication behavior changes. Version 1.1 was checked against current application source and retained test records on 11 November 2026. No live accounts or ballots were created for this documentation update.

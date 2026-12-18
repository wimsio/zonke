<?php
declare(strict_types=1);
namespace Zonke;
// Exact allowlist. No user-controlled PHP includes or arbitrary shell execution.
require_once __DIR__.'/community.php';
require_once __DIR__.'/gateway064.php';
if(PHP_SAPI!=='cli')register_shutdown_function(__NAMESPACE__.'\\mailShutdown66');
return [
 'GET'=>[
  'escrow'=>escrowPage65(...),
  'x402'=>checkout64(...),'x402-log'=>history64(...),
  'contact'=>fn()=>info62('contact'),'enquiries'=>enquiries62(...),'ads'=>fn()=>campaigns63(true),'text-ads'=>ads62(...),
  'advertise'=>advertise63(...),'my-ads'=>fn()=>campaigns63(false),'ad-media'=>media63(...),
  'clips'=>clips62(...),'clip'=>stream62(...),'review-clips'=>review62(...),'alerts'=>alerts62(...),
  'tickets'=>supportPage(...),
  'wallet'=>wLabPage(...),'wallet-invoice'=>wLabInvoicePage(...),'admin-wallet'=>wLabAdminPage(...),
  'admin-registration'=>registrationAdminPage(...),'admin-unverified'=>registrationUnverifiedPage(...),
  'admin-finance'=>financeAdminPage(...),'admin-finance-journal'=>financeJournalPage(...),'admin-finance-reconcile'=>financeReconcilePage(...),
  'studio-preview'=>fn()=>studioHome(true),'studio-entry-preview'=>studioEntryPreview(...),'studio-media'=>studioMediaView(...),'blog'=>fn()=>info62('blog'),'article'=>fn()=>studioPublicEntry('article'),'faq'=>fn()=>info62('faq'),
  'admin-market-reports'=>adminMarketReports(...),'saved-jobs'=>savedJobsPage(...),'invitations'=>invitationsPage(...),'avatar'=>avatarView(...),'portfolio-edit'=>portfolioEdit(...),'plan-edit'=>milestonePlanPage(...),'milestone-history'=>milestoneHistory(...),'trial'=>trialPage(...),'admin-trials'=>adminTrialPage(...),'admin-trial-detail'=>adminTrialDetail(...),'message-download'=>messageDownload(...),
  'security'=>securityPage(...),'mfa-challenge'=>mfaChallenge(...),'admin-access'=>adminAccessPage(...),'admin-mail'=>adminMailPage(...),
  'home'=>home(...),'login'=>loginPage(...),'register'=>registerPage(...),'verify'=>verifyPage(...),'forgot'=>forgotPage(...),
  'jobs'=>jobsPage(...),'job'=>jobPage(...),'job-edit'=>jobEdit(...),'my-jobs'=>myJobs(...),'job-bids'=>jobBids(...),'my-bids'=>myBids(...),
  'talents'=>talentsPage(...),'talent'=>talentPage(...),'dashboard'=>dashboard(...),'profile'=>profilePage(...),
  'projects'=>projectsPage(...),'project'=>projectPage(...),'download'=>download(...),'trial-new'=>trialNew(...),'trials'=>trialsPage(...),
  'messages'=>messagesPage(...),'chat'=>chatPage(...),'support'=>fn()=>info62('support'),'ticket'=>ticketPage(...),'notifications'=>notificationsPage(...),
  'page'=>fn()=>info62(queryText('slug')),'payments'=>financePaymentsPage(...),'admin'=>adminPage(...),'admin-jobs'=>adminJobs(...),'admin-users'=>adminUsers(...),'admin-disputes'=>adminDisputes(...),'admin-content'=>studioAdmin(...),'admin-taxonomy'=>adminTaxonomy(...),'admin-audit'=>adminAudit(...),'admin-health'=>adminHealth(...)
 ],
 'POST'=>[
  'escrow-reserve'=>reserve65(...),'escrow-check'=>checkEscrow65(...),'escrow-return'=>checkCancel65(...),
  'x402-api'=>api64(...),
  'contact-send'=>send62(...),'enquiry-update'=>enquiry62(...),'ad-save'=>adSave62(...),
  'ad-submit'=>submit63(...),'ad-decision'=>decision63(...),'ad-package'=>package63(...),'ad-event'=>event63(...),
  'clip-save'=>upload62(...),'clip-change'=>change62(...),'alert-read'=>read62(...),
  'wallet-lab-provider'=>wLabProviderPost(...),'wallet-lab-install'=>wLabInstallPost(...),'wallet-lab-settings'=>wLabSettingsPost(...),'wallet-lab-challenge'=>wLabChallengePost(...),'wallet-lab-proof'=>wLabProofPost(...),'wallet-lab-unlink'=>wLabUnlinkPost(...),'wallet-lab-invoice'=>wLabInvoicePost(...),'wallet-lab-check'=>wLabCheckPost(...),'wallet-lab-cancel'=>wLabCancelPost(...),
  'admin-registration-save'=>registrationAdminSave(...),'admin-unverified-resend'=>registrationAdminResend(...),
  'finance-install'=>finInstallPost(...),'finance-policy'=>finAdminSettings(...),'finance-grant'=>finGrantPost(...),'finance-opt-in'=>finOptInPost(...),'finance-fund'=>finFundPost(...),
  'studio-layout'=>studioSaveLayout(...),'studio-brand'=>studioSaveBrand(...),'studio-media-upload'=>studioMediaUpload(...),'studio-media-remove'=>studioMediaRemove(...),'studio-entry'=>studioSaveEntry(...),'studio-entry-remove'=>studioRemoveEntry(...),'studio-faq'=>studioSaveFaq(...),'studio-faq-remove'=>studioRemoveFaq(...),'studio-advert'=>studioSaveAdvert(...),'studio-publish'=>studioPublish(...),'studio-rollback'=>studioRollback(...),
  'job-close'=>jobClose(...),'bid-edit'=>bidEdit(...),'saved-toggle'=>savedToggle(...),'profile-market'=>profileMarketSave(...),'avatar-save'=>avatarSave(...),'avatar-delete'=>avatarDelete(...),'portfolio-save'=>portfolioSave(...),'invitation-new'=>invitationNew(...),'invitation-accept'=>fn()=>invitationTransition('accepted'),'invitation-decline'=>fn()=>invitationTransition('declined'),'invitation-revoke'=>fn()=>invitationTransition('revoked'),'plan-propose'=>milestonePlanPropose(...),'plan-accept'=>fn()=>milestonePlanDecision('accepted'),'plan-decline'=>fn()=>milestonePlanDecision('declined'),'plan-withdraw'=>fn()=>milestonePlanDecision('withdrawn'),'trial-decline'=>fn()=>trialAction('decline'),'trial-withdraw'=>fn()=>trialAction('withdraw'),'trial-changes'=>fn()=>trialAction('changes'),'admin-trial-resolve'=>adminTrialResolve(...),'message-upload'=>messageUpload(...),
  'mfa-challenge'=>mfaChallengePost(...),'mfa-begin'=>mfaBegin(...),'mfa-enable'=>mfaEnable(...),'mfa-recovery'=>mfaRecovery(...),'mfa-disable'=>mfaDisable(...),'security-revoke'=>securityRevoke(...),'admin-access-save'=>adminAccessSave(...),'sender-check'=>checkSender69(...),'admin-smtp'=>adminSmtp67(...),'admin-mail-test'=>adminMailTest(...),'admin-mail-process'=>adminMailProcess(...),
  'login'=>loginPost(...),'register'=>registerPost(...),'logout'=>logoutPost(...),'verify'=>verifyPost(...),'resend'=>resendPost(...),'forgot'=>forgotPost(...),'reset'=>resetPost(...),'password'=>passwordPost(...),
  'job-save'=>jobSave(...),'bid-new'=>bidNew(...),'bid-withdraw'=>bidWithdraw(...),'bid-shortlist'=>bidShortlist(...),'hire'=>hirePost(...),
  'profile'=>profileSave(...),'skills-save'=>skillsSave(...),'portfolio-new'=>portfolioNew(...),'portfolio-toggle'=>portfolioToggle(...),'education-new'=>educationNew(...),'education-delete'=>educationDelete(...),
  'milestone-submit'=>fn()=>milestoneAction('submit'),'milestone-accept'=>fn()=>milestoneAction('accept'),'milestone-changes'=>fn()=>milestoneAction('changes'),'upload'=>uploadPost(...),'dispute'=>disputePost(...),'review'=>reviewPost(...),
  'trial-create'=>trialCreate(...),'trial-accept'=>fn()=>trialAction('accept'),'trial-submit'=>fn()=>trialAction('submit'),'trial-complete'=>fn()=>trialAction('complete'),'trial-report'=>fn()=>trialAction('report'),'trial-cancel'=>fn()=>trialAction('cancel'),
  'chat-start'=>chatStart(...),'chat-send'=>chatSend(...),'chat-block'=>chatBlock(...),'chat-read'=>chatRead(...),'ticket-new'=>ticketNew(...),'ticket-reply'=>ticketReply(...),'ticket-close'=>ticketClose(...),'notifications-read'=>notificationsRead(...),
  'admin-job-approve'=>fn()=>adminJob('open'),'admin-job-reject'=>fn()=>adminJob('rejected'),'admin-user-toggle'=>adminUserToggle(...),'admin-dispute-resolve'=>adminDisputeResolve(...),'admin-category-new'=>adminCategoryNew(...),'admin-skill-new'=>adminSkillNew(...),'admin-category-toggle'=>fn()=>adminTaxToggle('category'),'admin-skill-toggle'=>fn()=>adminTaxToggle('skill')
 ]
];

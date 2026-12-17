<body>
	<div class="big-div">
		<!-- Top Bar -->
		<?php require_once(__ROOT__ . "/includes/top_bar.php"); ?>
		<!-- End Top Bar -->

		<!-- Navigation -->
		<?php require_once(__ROOT__ . "/includes/nav_bar.php"); ?>
		<!-- End Navigation -->

		<!-- Start Fixed Background IMG -->
		<div class="fixed-background fixed-background-nothome">
			<div class="row text-light bannerOpaqueLayerRed" style="height: 6rem; padding-top: 20px;">
				<div class="col-12 text-center ">
					<h1 class="clubhouseHeading">Charitable Contributions</h1>
				</div>
			</div>
			<div class="fixed-wrap">
				<div class="fixed fixed-nothome"></div>
			</div>
		</div>
		<!-- End Fixed Background IMG -->		

		<div class="col-12 text-center mt-2 bodydiv">
			<h1 class="text-dark pt-4">Support the Suburban Alcoholic Foundation</h1>
			<div class="border-top border-primary w-25 mx-auto my-3"></div>
			<p class="lead"></p>
		</div>

		<div class="container-fluid my-5 bodydiv">
			<div class="row mb-4">
				<div class="col-md-7">
					<h3 class="h3_darkred">About Charitable Contributions</h3>
					<p class="statement2">The Suburban Alcoholic Foundation is a registered 501(c)(3) tax-exempt Texas non-profit organization. All charitable contributions to SAF are tax-deductible as allowed by law. The SAF accepts three kinds of charitable donations.</p><br>

					<h3 class="h3_darkred">Donations by AA Members/Related Entities</h3>
					<p class="statement2">Per Article 7 of the SAF’s Bylaws, non-SAF dues contributions may be made to the SAF by AA members and related entities. The amount is capped at $5,000.00 per year. Charitable donations by an AA member in excess of that amount may be approved on a case-by-case basis by the SAF Board of Trustees. Receipts for this category of charitable donations are available in the SAF business office at 2809 Northland Drive.</p><br>

					<h3 class="h3_darkred">Donations by Non-AA Entities</h3>
					<p class="statement2">Donations by non-AA entities are capped at $5,000 per year and require approval by the SAF Board of Trustees.</p><br>

					<h3 class="h3_darkred">Dedicated Capital Campaigns</h3>
					<p class="statement2">Contributions dedicated to a specific SAF Board of Trustees-approved capital improvement campaign are capped at $10,000.00 per donor.</p><br>

					<h3 class="h3_darkred">Bequests Contained in Wills</h3>
					<p class="statement2">The SAF accepts bequests in wills made by AA members. Bequests are limited to a maximum of $10,000.00 on a one-time basis. The use of such bequests is exclusively determined by the SAF Board of Trustees. Interested AA members, their estates and/or estate representatives may contact the SAF at the following address and phone number:</p><br>

					<p class="" style="color: #8C0806; line-height: 2rem; font-size: 1.2rem;">
					The Suburban Alcoholic Foundation (SAF)<br>
					A Texas 501(c)(3) Non-Profit Corporation<br>
					2809 Northland Drive, Austin, TX 78757<br>
					safaustin.org | (512) 452-6784
					</p>


				</div>

				<div class="col-md-5" >
					<div class="payDues">
						<h3 class="h3_darkred">Make a Charitable Contribution Today</h3>
					</div>
					<div style="background: #d8ebf9; border: 3px solid #b0cde1; border-radius: 8px; padding:10px; margin: 0px 0px 20px 0px; color: #2b2b2b;">
						<strong>Service charges:</strong> <em>The SAF does incur a service charge for donations made by credit card or other electronic payment methods.  
							Charitable donations made by check allow all of a contribution to reach SAF's bank account.
						<br/>Contact the office for details.</em>
					</div>
					<div style="background: #ddd; border-radius: 8px; padding:10px; margin: 0px 0px 20px 0px;">
						
						<div id="paypal-container-CTXE2M3LNCB3E"></div>
						<script>
						paypal.HostedButtons({
							hostedButtonId: "CTXE2M3LNCB3E",
						}).render("#paypal-container-CTXE2M3LNCB3E")
						</script>
					</div>
					

				</div>

			</div>
			<div class="row mb-4">
				<div style="background: #f7dede; border-radius: 8px; padding:10px; margin: 0px 7%; color: #2b2b2b; text-align: center;">
					<h3 class="h3_darkred">QUESTIONS</h3>
					<div style="">
If you have questions about a charitable contribution, or would like to discuss donation options that require SAF Board of Trustees approval, 
you may call the SAF office at (512) 452-6784, email the foundation at <a href="mailto:info@safaustin.org">info@safaustin.org</a>, 
	and/or contact the 2026/27 SAF Board of Trustees chairperson Jennifer I. at (512) 751-0577.
					</div>
			</div>
			
		</div>



		
		<!-- Start Fixed Background IMG -->

		<!-- End Fixed Background IMG -->

		<!-- Start Footer -->
		<?php
		require_once(__ROOT__ . "/includes/footer.php");
		?>
		<!-- End Footer -->
		<!-- Start Socket -->
		<?php
		require_once(__ROOT__ . "/includes/socket.php");
		?>
		<!-- End Socket -->
	</div>

</body>
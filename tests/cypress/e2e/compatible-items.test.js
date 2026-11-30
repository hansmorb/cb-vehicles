// E2E coverage for the compatible items / hitch display migrated from the
// freielasten theme into cb-vehicles.
//
// The fixture WXR contains the CommonsBooking example content extended with
// hitches: item 30 is a cargo bike with a Weber hitch (80 kg capacity), items
// 900 and 901 are matching trailers at the same / another location and item
// 902 is a trailer with a non-matching hitch. Trailer 901 weighs more than the
// bike hitch capacity.
const bikeSlug = "basictest-noadmin";
const trailerSameLocationSlug = "hitch-test-trailer-same-location";
const itemWithoutHitchSlug = "weeklyrepetition-noadmin";

describe("CB Vehicles compatible items", () => {
  before(() => {
    cy.setupCompatibleItems();
  });

  after(() => {
    // Make sure a failing test does not leave the feature disabled.
    cy.setShowCompatibleItems(true);
    cy.setCheckHitchCapacity(false);
  });

  it("shows compatible trailers grouped by location on a bike page", () => {
    cy.visit(`/?cb_item=${bikeSlug}`);

    cy.get(".cb-vehicles-compatible-items").should("exist");
    cy.contains("button.accordion", "Compatible trailers").should("exist");

    cy.get('[data-cb-vehicles-group="same"]')
      .should("contain", "Hitch Test Trailer Same Location")
      .and("not.contain", "Hitch Test Trailer Other Location");

    cy.get('[data-cb-vehicles-group="other"]').should(
      "contain",
      "Hitch Test Trailer Other Location"
    );

    cy.get(".cb-vehicles-compatible-items").should(
      "not.contain",
      "Hitch Test Trailer Incompatible Hitch"
    );
  });

  it("renders the availability of compatible items", () => {
    cy.visit(`/?cb_item=${bikeSlug}`);

    cy.get(
      '[data-cb-vehicles-group="same"] .card .cb-postgrid-item-availability-day'
    ).should("have.length", 7);
  });

  it("optionally filters trailers by hitch capacity", () => {
    cy.setCheckHitchCapacity(false);
    cy.visit(`/?cb_item=${bikeSlug}`);
    cy.get('[data-cb-vehicles-group="other"]').should(
      "contain",
      "Hitch Test Trailer Other Location"
    );

    cy.setCheckHitchCapacity(true);
    cy.visit(`/?cb_item=${bikeSlug}`);
    cy.get('[data-cb-vehicles-group="same"]').should(
      "contain",
      "Hitch Test Trailer Same Location"
    );
    cy.get(".cb-vehicles-compatible-items").should(
      "not.contain",
      "Hitch Test Trailer Other Location"
    );
  });

  it("shows compatible bikes on a trailer page", () => {
    cy.visit(`/?cb_item=${trailerSameLocationSlug}`);

    cy.get(".cb-vehicles-compatible-items").should("exist");
    cy.contains("button.accordion", "Compatible bikes").should("exist");
    cy.get('[data-cb-vehicles-group="same"]').should(
      "contain",
      "BasicTest"
    );
  });

  it("does not render for items without hitches", () => {
    cy.visit(`/?cb_item=${itemWithoutHitchSlug}`);

    cy.get(".cb-vehicles-compatible-items").should("not.exist");
  });

  it("does not render when show_compatible_items is disabled", () => {
    cy.setShowCompatibleItems(false);

    cy.visit(`/?cb_item=${bikeSlug}`);
    cy.get(".cb-vehicles-compatible-items").should("not.exist");
    cy.get(".cb-vehicles-top-infos").should("exist");
  });
});

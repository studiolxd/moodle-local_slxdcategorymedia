@local @local_slxdcategorymedia @_file_upload
Feature: Icon and header photo of a course category
  In order to show the areas of the course catalogue with their own images
  As a manager
  I need to upload an icon and a header photo to each course category

  Background:
    Given the following "categories" exist:
      | name      | category | idnumber |
      | Languages | 0        | LANG     |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | One      | manager1@example.com |
      | creator1 | Creator   | One      | creator1@example.com |
    And the following "role assigns" exist:
      | user     | role          | contextlevel | reference |
      | manager1 | manager       | Category     | LANG      |
      | creator1 | coursecreator | Category     | LANG      |

  @javascript
  Scenario: A manager uploads the icon and the header photo of a category
    Given I log in as "manager1"
    And I visit "/course/management.php"
    And I follow "Languages"
    When I navigate to "Category images" in current page administration
    Then I should see "Icon and header photo of the category «Languages»"
    And I should see "None"
    And I upload "local/slxdcategorymedia/tests/fixtures/icon.svg" file to "Icon" filemanager
    And I upload "local/slxdcategorymedia/tests/fixtures/photo.jpg" file to "Header photo" filemanager
    And I press "Save changes"
    And I should see "Changes saved"
    And "//img[@alt='Icon of Languages' and contains(@src, '/local_slxdcategorymedia/icon/')]" "xpath_element" should exist
    And "//img[@alt='Header photo of Languages' and contains(@src, '/local_slxdcategorymedia/banner/')]" "xpath_element" should exist

  @javascript
  Scenario: A manager removes the header photo of a category
    Given I log in as "manager1"
    And I visit "/course/management.php"
    And I follow "Languages"
    And I navigate to "Category images" in current page administration
    And I upload "local/slxdcategorymedia/tests/fixtures/photo.jpg" file to "Header photo" filemanager
    And I press "Save changes"
    When I delete "photo.jpg" from "Header photo" filemanager
    And I press "Save changes"
    Then "//img[@alt='Header photo of Languages']" "xpath_element" should not exist

  Scenario: Course creators cannot manage the images of a category
    Given I log in as "creator1"
    When I am on course index
    And I follow "Languages"
    Then "Category images" "link" should not exist

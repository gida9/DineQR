# DineQR Automated Test Output

Database preflight: SQLite memory verified.

```

  [30;42;1m PASS [39;49;22m[39m Tests\Unit\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mthat true is true[39m

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AuthenticationFlowTest[39m
  [32;1m✓[39;22m[90m [39m[90mregistration creates restaurant owner[39m[90m                               [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mvalid login[39m[90m                                                         [39m [90m0.02s[39m  
  [32;1m✓[39;22m[90m [39m[90minvalid login is rejected[39m[90m                                           [39m [90m0.22s[39m  
  [32;1m✓[39;22m[90m [39m[90mguest cannot open restaurants[39m[90m                                       [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90muser cannot open another restaurant[39m[90m                                 [39m [90m0.02s[39m  
  [32;1m✓[39;22m[90m [39m[90mowner can open own dashboard[39m[90m                                        [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mlogout[39m[90m                                                              [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mthe application returns a successful response[39m[90m                       [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\JourneyPreviewTest[39m
  [32;1m✓[39;22m[90m [39m[90mowner can preview customer journey[39m[90m                                  [39m [90m0.02s[39m  
  [32;1m✓[39;22m[90m [39m[90mguest cannot preview[39m[90m                                                [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mforeign owner cannot preview[39m[90m                                        [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwaiter cannot edit design preview[39m[90m                                   [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\MenuPublishingTest[39m
  [32;1m✓[39;22m[90m [39m[90mdraft menu is not public[39m[90m                                            [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mowner can open builder and preview[39m[90m                                  [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mpublish and unpublish[39m[90m                                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mempty menu cannot be published[39m[90m                                      [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mother user cannot edit menu theme[39m[90m                                   [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\RestaurantAuthorizationTest[39m
  [32;1m✓[39;22m[90m [39m[90mowner can manage menu[39m[90m                                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mcross restaurant access is denied[39m
  [32;1m✓[39;22m[90m [39m[90mwaiter cannot manage payments[39m
  [32;1m✓[39;22m[90m [39m[90mdisabled membership is denied[39m
  [32;1m✓[39;22m[90m [39m[90mdisabled restaurant is denied[39m
  [32;1m✓[39;22m[90m [39m[90mkitchen role permissions[39m

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\RestaurantManagementTest[39m
  [32;1m✓[39;22m[90m [39m[90mowner can manage menu[39m[90m                                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mforeign category cannot be used[39m[90m                                     [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mtable creation generates token[39m[90m                                      [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mother restaurant is forbidden[39m[90m                                       [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\SecureTableBillingTest[39m
  [32;1m✓[39;22m[90m [39m[90mshared bill requires grant[39m[90m                                          [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mvalid link shows all table orders[39m[90m                                   [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mexpired link is rejected[39m[90m                                            [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mgrant cannot access another restaurant[39m[90m                              [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mclosed session revokes bill access[39m[90m                                  [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mpartial table payment[39m[90m                                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mtable payment cannot exceed balance[39m[90m                                 [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mduplicate reference is not paid twice[39m[90m                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90munpaid table cannot close[39m[90m                                           [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mfull payment releases table[39m[90m                                         [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwaiter cannot pay table bill[39m[90m                                        [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mforeign table session cannot be paid[39m[90m                                [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\StationSecurityTest[39m
  [32;1m✓[39;22m[90m [39m[90mkitchen feed requires password[39m[90m                                      [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwrong password does not unlock station[39m[90m                              [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mkitchen cannot access another kitchen[39m[90m                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwaiter access does not unlock kitchen[39m[90m                               [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mdisabled kitchen access is revoked[39m[90m                                  [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mpassword change revokes existing access[39m[90m                             [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mexpired station link is rejected[39m[90m                                    [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwaiter order requires station login[39m[90m                                 [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mdisabled restaurant revokes station[39m[90m                                 [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mkitchen login does not grant admin access[39m[90m                           [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mkitchen cannot modify foreign order[39m[90m                                 [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\VehicleBillingTest[39m
  [32;1m✓[39;22m[90m [39m[90mpartial payment is recorded[39m[90m                                         [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mpayment cannot exceed balance[39m[90m                                       [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mduplicate payment is not recorded twice[39m[90m                             [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mwaiter cannot record payment[39m[90m                                        [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mforeign order cannot be paid[39m[90m                                        [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90munpaid order cannot be completed[39m[90m                                    [39m [90m0.01s[39m  
  [32;1m✓[39;22m[90m [39m[90mfully paid order can be completed[39m[90m                                   [39m [90m0.01s[39m  

  [90mTests:[39m    [32;1m58 passed[39;22m[90m (140 assertions)[39m
  [90mDuration:[39m [39m0.90s[39m


```

Browser and concurrency testing remain required.

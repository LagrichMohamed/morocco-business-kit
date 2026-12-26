<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum PaymentMethod: int
{
    case Cash = 1;
    case Cheque = 2;
    case DirectDebit = 3;
    case Transfer = 4;
    case Bill = 5;
    case Offset = 6;
    case Other = 7;
}
